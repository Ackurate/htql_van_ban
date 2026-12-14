<?php

namespace Tests\Unit;

use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use App\Services\AttachmentStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\Concerns\BuildsTestFiles;
use Tests\TestCase;

class AttachmentStorageServiceTest extends TestCase
{
    use BuildsTestFiles;
    use RefreshDatabase;

    private AttachmentStorageService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('document.storage_disk', 'local'));
        $this->service = app(AttachmentStorageService::class);
    }

    public function test_it_stores_valid_pdf_with_uuid_path_and_sha256(): void
    {
        $dept = Department::factory()->create();
        $clerk = User::factory()->clerk()->forDepartment($dept)->create();
        $document = Document::factory()->create([
            'department_id' => $dept->id,
            'created_by' => $clerk->id,
        ]);

        $pdf = $this->makePdf('../evil-name.pdf');
        $attachment = $this->service->store($pdf, $document, $clerk);

        $disk = config('document.storage_disk', 'local');
        Storage::disk($disk)->assertExists($attachment->storage_path);
        $this->assertMatchesRegularExpression('#^documents/\d{4}/\d{2}/[0-9a-f\-]{36}\.pdf$#', $attachment->storage_path);
        $this->assertSame('evil-name.pdf', $attachment->original_name);
        $this->assertSame('application/pdf', $attachment->mime_type);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $attachment->file_hash);
        $this->assertTrue($this->service->verifyIntegrity($attachment));
    }

    public function test_it_stores_valid_docx_with_canonical_mime_and_sha256(): void
    {
        $dept = Department::factory()->create();
        $clerk = User::factory()->clerk()->forDepartment($dept)->create();
        $document = Document::factory()->create([
            'department_id' => $dept->id,
            'created_by' => $clerk->id,
        ]);

        $docx = $this->makeDocx('cong-van.docx');
        $attachment = $this->service->store($docx, $document, $clerk);

        $disk = config('document.storage_disk', 'local');
        Storage::disk($disk)->assertExists($attachment->storage_path);
        $this->assertMatchesRegularExpression('#^documents/\d{4}/\d{2}/[0-9a-f\-]{36}\.docx$#', $attachment->storage_path);
        $this->assertSame('application/vnd.openxmlformats-officedocument.wordprocessingml.document', $attachment->mime_type);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $attachment->file_hash);
        $this->assertTrue($this->service->verifyIntegrity($attachment));
    }

    public function test_it_rejects_spoofed_pdf_magic_bytes(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->validateFile($this->makeSpoofedPdf());
    }

    public function test_it_rejects_spoofed_docx_without_ooxml_entries(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->validateFile($this->makeSpoofedDocxZipWithoutWordXml());
    }

    public function test_it_rejects_plain_text_renamed_as_docx(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->validateFile($this->makeSpoofedDocxPlain());
    }

    public function test_it_detects_tampered_file_integrity_mismatch(): void
    {
        $dept = Department::factory()->create();
        $clerk = User::factory()->clerk()->forDepartment($dept)->create();
        $document = Document::factory()->create([
            'department_id' => $dept->id,
            'created_by' => $clerk->id,
        ]);

        $attachment = $this->service->store($this->makePdf('ok.pdf'), $document, $clerk);

        $disk = config('document.storage_disk', 'local');
        Storage::disk($disk)->put($attachment->storage_path, '%PDF-1.4 tampered');

        $this->assertFalse($this->service->verifyIntegrity($attachment));
    }
}
