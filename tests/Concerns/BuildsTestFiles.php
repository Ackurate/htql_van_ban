<?php

namespace Tests\Concerns;

use Illuminate\Http\UploadedFile;

trait BuildsTestFiles
{
    protected function makePdf(string $name = 'document.pdf', string $body = 'Noi dung van ban PDF mau'): UploadedFile
    {
        $content = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n% {$body}\n%%EOF\n";

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    protected function makeDocx(string $name = 'document.docx', string $body = 'Noi dung DOCX'): UploadedFile
    {
        $zipContent = $this->buildStoredZip([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"></Relationships>',
            'word/document.xml' => '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'.$body.'</w:t></w:r></w:p></w:body></w:document>',
        ]);

        return UploadedFile::fake()->createWithContent($name, $zipContent);
    }

    protected function makeSpoofedPdf(string $name = 'malware.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "MZ\x90\x00\x03\x00\x00\x00<?php phpinfo(); ?>");
    }

    protected function makeSpoofedDocxPlain(string $name = 'fake.docx'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, '<html><script>alert(1)</script></html>');
    }

    protected function makeSpoofedDocxZipWithoutWordXml(string $name = 'bad-zip.docx'): UploadedFile
    {
        $zipContent = $this->buildStoredZip([
            'readme.txt' => 'This is just a plain zip file without OOXML structure.',
        ]);

        return UploadedFile::fake()->createWithContent($name, $zipContent);
    }

    /**
     * Build a valid uncompressed (STORE) ZIP archive in pure PHP without ZipArchive.
     *
     * @param  array<string, string>  $files
     */
    protected function buildStoredZip(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $entryCount = 0;

        foreach ($files as $filename => $content) {
            $offset = strlen($localData);
            $crc = crc32($content);
            $size = strlen($content);
            $nameLen = strlen($filename);

            $localHeader = "PK\x03\x04"
                .pack('v', 20)
                .pack('v', 0)
                .pack('v', 0)
                .pack('v', 0)
                .pack('v', 0)
                .pack('V', $crc)
                .pack('V', $size)
                .pack('V', $size)
                .pack('v', $nameLen)
                .pack('v', 0)
                .$filename;

            $localData .= $localHeader.$content;

            $centralHeader = "PK\x01\x02"
                .pack('v', 20)
                .pack('v', 20)
                .pack('v', 0)
                .pack('v', 0)
                .pack('v', 0)
                .pack('v', 0)
                .pack('V', $crc)
                .pack('V', $size)
                .pack('V', $size)
                .pack('v', $nameLen)
                .pack('v', 0)
                .pack('v', 0)
                .pack('v', 0)
                .pack('v', 0)
                .pack('V', 0)
                .pack('V', $offset)
                .$filename;

            $centralDir .= $centralHeader;
            $entryCount++;
        }

        $cdOffset = strlen($localData);
        $cdSize = strlen($centralDir);

        $eocd = "PK\x05\x06"
            .pack('v', 0)
            .pack('v', 0)
            .pack('v', $entryCount)
            .pack('v', $entryCount)
            .pack('V', $cdSize)
            .pack('V', $cdOffset)
            .pack('v', 0);

        return $localData.$centralDir.$eocd;
    }
}
