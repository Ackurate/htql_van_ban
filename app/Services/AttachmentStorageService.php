<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class AttachmentStorageService
{
    private const PDF_MIME = 'application/pdf';

    private const DOCX_MIME = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    public function validateFile(UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $allowedExtensions = config('document.allowed_extensions', ['pdf', 'docx']);

        if (! in_array($extension, $allowedExtensions, true)) {
            throw new InvalidArgumentException('Định dạng tệp không được phép. Chỉ chấp nhận PDF hoặc DOCX.');
        }

        $maxBytes = (int) config('document.max_file_size_kb', 20480) * 1024;
        if (($file->getSize() ?? 0) > $maxBytes) {
            throw new InvalidArgumentException('Dung lượng tệp vượt quá giới hạn cho phép.');
        }

        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_readable($realPath)) {
            throw new InvalidArgumentException('Không thể đọc nội dung tệp tải lên.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo ? (finfo_file($finfo, $realPath) ?: '') : ($file->getMimeType() ?? '');
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowedMimes = config('document.allowed_mimes', [self::PDF_MIME, self::DOCX_MIME]);

        if ($extension === 'pdf') {
            if (! in_array(self::PDF_MIME, $allowedMimes, true)) {
                throw new InvalidArgumentException('Hệ thống hiện không cho phép tệp PDF.');
            }

            if ($detectedMime !== self::PDF_MIME) {
                throw new InvalidArgumentException('MIME type thực tế của tệp không khớp định dạng PDF.');
            }

            $handle = fopen($realPath, 'rb');
            $magic = $handle ? fread($handle, 5) : '';
            if ($handle) {
                fclose($handle);
            }

            if ($magic !== '%PDF-') {
                throw new InvalidArgumentException('Tệp PDF không hợp lệ (sai magic bytes).');
            }

            return;
        }

        if ($extension === 'docx') {
            if (! in_array(self::DOCX_MIME, $allowedMimes, true)) {
                throw new InvalidArgumentException('Hệ thống hiện không cho phép tệp DOCX.');
            }

            $acceptableZipMimes = [
                self::DOCX_MIME,
                'application/zip',
                'application/x-zip-compressed',
                'application/octet-stream',
            ];

            if (! in_array($detectedMime, $acceptableZipMimes, true)) {
                throw new InvalidArgumentException('MIME type thực tế của tệp không khớp định dạng DOCX.');
            }

            $handle = fopen($realPath, 'rb');
            $magic = $handle ? fread($handle, 4) : '';
            if ($handle) {
                fclose($handle);
            }

            if ($magic !== "PK\x03\x04") {
                throw new InvalidArgumentException('Tệp DOCX không phải gói ZIP hợp lệ.');
            }

            if (! $this->hasRequiredDocxEntries($realPath)) {
                throw new InvalidArgumentException('Tệp DOCX thiếu cấu trúc OOXML bắt buộc ([Content_Types].xml hoặc word/document.xml).');
            }

            return;
        }

        throw new InvalidArgumentException('Định dạng tệp không được hỗ trợ.');
    }

    public function store(UploadedFile $file, Document $document, User $uploader): DocumentAttachment
    {
        $this->validateFile($file);

        $extension = strtolower($file->getClientOriginalExtension());
        $canonicalMime = $extension === 'pdf' ? self::PDF_MIME : self::DOCX_MIME;

        $baseName = basename($file->getClientOriginalName());
        $cleanName = preg_replace('/[\x00-\x1F\x7F]/u', '', $baseName) ?: ('document.'.$extension);
        $cleanName = mb_substr($cleanName, 0, 255);

        $storagePath = sprintf(
            'documents/%s/%s/%s.%s',
            now()->format('Y'),
            now()->format('m'),
            Str::uuid()->toString(),
            $extension,
        );

        $disk = $this->disk();
        $stream = fopen($file->getRealPath(), 'rb');
        if ($stream === false) {
            throw new InvalidArgumentException('Không thể mở tệp để lưu trữ.');
        }

        try {
            Storage::disk($disk)->put($storagePath, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $fileHash = $this->computeStoredSha256($storagePath);

        return DocumentAttachment::create([
            'document_id' => $document->id,
            'original_name' => $cleanName,
            'storage_path' => $storagePath,
            'mime_type' => $canonicalMime,
            'file_size' => (int) ($file->getSize() ?? Storage::disk($disk)->size($storagePath)),
            'file_hash' => $fileHash,
            'uploaded_by' => $uploader->id,
        ]);
    }

    public function verifyIntegrity(DocumentAttachment $attachment): bool
    {
        $disk = $this->disk();

        if (! Storage::disk($disk)->exists($attachment->storage_path)) {
            return false;
        }

        $actualHash = $this->computeStoredSha256($attachment->storage_path);

        return hash_equals($attachment->file_hash, $actualHash);
    }

    public function stream(DocumentAttachment $attachment): StreamedResponse
    {
        $disk = $this->disk();

        return response()->streamDownload(
            function () use ($disk, $attachment): void {
                $stream = Storage::disk($disk)->readStream($attachment->storage_path);
                if ($stream !== false) {
                    fpassthru($stream);
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            },
            $attachment->original_name,
            [
                'Content-Type' => $attachment->mime_type,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, private',
            ],
        );
    }

    private function disk(): string
    {
        return (string) config('document.storage_disk', 'local');
    }

    private function computeStoredSha256(string $storagePath): string
    {
        $stream = Storage::disk($this->disk())->readStream($storagePath);
        if ($stream === false) {
            throw new InvalidArgumentException('Không thể đọc tệp từ bộ nhớ riêng tư để tính SHA-256.');
        }

        try {
            $ctx = hash_init('sha256');
            hash_update_stream($ctx, $stream);

            return hash_final($ctx);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    private function hasRequiredDocxEntries(string $path): bool
    {
        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive;
            if ($zip->open($path) !== true) {
                return false;
            }

            $hasContentTypes = $zip->locateName('[Content_Types].xml') !== false;
            $hasWordDoc = $zip->locateName('word/document.xml') !== false;
            $zip->close();

            return $hasContentTypes && $hasWordDoc;
        }

        $entries = $this->readZipCentralDirectoryNames($path);

        return in_array('[Content_Types].xml', $entries, true)
            && in_array('word/document.xml', $entries, true);
    }

    /**
     * Pure-PHP ZIP central directory parser used when ext-zip is not loaded.
     *
     * @return list<string>
     */
    private function readZipCentralDirectoryNames(string $path): array
    {
        $fileSize = filesize($path);
        if ($fileSize === false || $fileSize < 22) {
            return [];
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        try {
            $readLength = min($fileSize, 65557);
            fseek($handle, $fileSize - $readLength);
            $tail = fread($handle, $readLength);
            if ($tail === false) {
                return [];
            }

            $eocdPos = strrpos($tail, "PK\x05\x06");
            if ($eocdPos === false || strlen($tail) - $eocdPos < 22) {
                return [];
            }

            $eocd = unpack(
                'vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen',
                substr($tail, $eocdPos + 4, 18)
            );

            if (! is_array($eocd)) {
                return [];
            }

            $cdOffset = (int) $eocd['cdOffset'];
            $cdSize = (int) $eocd['cdSize'];
            $totalEntries = (int) $eocd['totalEntries'];

            if ($cdOffset < 0 || $cdSize <= 0 || $cdOffset + $cdSize > $fileSize) {
                return [];
            }

            fseek($handle, $cdOffset);
            $cdData = fread($handle, $cdSize);
            if ($cdData === false || strlen($cdData) < $cdSize) {
                return [];
            }

            $names = [];
            $cursor = 0;

            for ($i = 0; $i < $totalEntries && $cursor + 46 <= $cdSize; $i++) {
                if (substr($cdData, $cursor, 4) !== "PK\x01\x02") {
                    break;
                }

                $header = unpack(
                    'vverMade/vverNeed/vflags/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen',
                    substr($cdData, $cursor + 4, 30)
                );

                if (! is_array($header)) {
                    break;
                }

                $nameLen = (int) $header['nameLen'];
                $extraLen = (int) $header['extraLen'];
                $commentLen = (int) $header['commentLen'];

                if ($cursor + 46 + $nameLen > $cdSize) {
                    break;
                }

                $names[] = substr($cdData, $cursor + 46, $nameLen);
                $cursor += 46 + $nameLen + $extraLen + $commentLen;
            }

            return $names;
        } finally {
            fclose($handle);
        }
    }
}
