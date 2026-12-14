<?php

namespace Tests\Feature;

use App\Enums\ConfidentialityLevel;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsTestFiles;
use Tests\TestCase;

class AttachmentSecurityAndIntegrityTest extends TestCase
{
    use BuildsTestFiles;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('document.storage_disk', 'local'));
    }

    public function test_clerk_can_create_document_with_valid_pdf_and_docx_in_private_storage(): void
    {
        $dept = Department::factory()->create(['code' => 'P_CNTT']);
        $clerk = User::factory()->clerk()->forDepartment($dept)->create();

        $response = $this->actingAs($clerk)->post(route('documents.store'), [
            'document_number' => '101/CV-CNTT',
            'title' => 'Văn bản triển khai hệ thống',
            'summary' => 'Tóm tắt nội dung',
            'type' => DocumentType::Incoming->value,
            'department_id' => $dept->id,
            'confidentiality' => ConfidentialityLevel::Normal->value,
            'issued_date' => now()->toDateString(),
            'deadline' => now()->addDays(5)->toDateString(),
            'attachments' => [
                $this->makePdf('van-ban.pdf'),
                $this->makeDocx('phu-luc.docx'),
            ],
        ]);

        $document = Document::query()->where('document_number', '101/CV-CNTT')->firstOrFail();
        $response->assertRedirect(route('documents.show', $document));

        $this->assertSame(DocumentStatus::Draft, $document->status);
        $this->assertCount(2, $document->attachments);

        $disk = config('document.storage_disk', 'local');
        foreach ($document->attachments as $attachment) {
            Storage::disk($disk)->assertExists($attachment->storage_path);
            $this->assertSame(64, strlen($attachment->file_hash));
            $this->assertFileDoesNotExist(public_path('storage/'.$attachment->storage_path));
        }

        $this->assertDatabaseHas('audit_logs', ['action' => 'CREATE_DOC', 'target_id' => $document->id]);
        $this->assertSame(2, AuditLog::query()->where('action', 'UPLOAD_FILE')->count());
    }

    public function test_spoofed_pdf_and_docx_uploads_are_rejected_with_validation_errors(): void
    {
        $dept = Department::factory()->create();
        $clerk = User::factory()->clerk()->forDepartment($dept)->create();

        $response = $this->actingAs($clerk)->post(route('documents.store'), [
            'document_number' => '102/CV-ERR',
            'title' => 'Tệp giả mạo',
            'type' => DocumentType::Incoming->value,
            'department_id' => $dept->id,
            'confidentiality' => ConfidentialityLevel::Normal->value,
            'issued_date' => now()->toDateString(),
            'attachments' => [$this->makeSpoofedPdf('shell.pdf')],
        ]);

        $response->assertSessionHasErrors('attachments.0');
        $this->assertDatabaseMissing('documents', ['document_number' => '102/CV-ERR']);

        $responseDocx = $this->actingAs($clerk)->post(route('documents.store'), [
            'document_number' => '103/CV-ERR',
            'title' => 'Tệp DOCX giả',
            'type' => DocumentType::Incoming->value,
            'department_id' => $dept->id,
            'confidentiality' => ConfidentialityLevel::Normal->value,
            'issued_date' => now()->toDateString(),
            'attachments' => [$this->makeSpoofedDocxZipWithoutWordXml('fake.docx')],
        ]);

        $responseDocx->assertSessionHasErrors('attachments.0');
        $this->assertDatabaseMissing('documents', ['document_number' => '103/CV-ERR']);
    }

    public function test_clerk_can_edit_and_submit_document_and_is_blocked_from_downloading_secret_file_after_submit(): void
    {
        $deptA = Department::factory()->create(['code' => 'P_A']);
        $deptB = Department::factory()->create(['code' => 'P_B']);
        $clerk = User::factory()->clerk()->forDepartment($deptA)->create();

        $this->actingAs($clerk)->post(route('documents.store'), [
            'document_number' => '200/TM-NB',
            'title' => 'Văn bản tối mật',
            'type' => DocumentType::Internal->value,
            'department_id' => $deptA->id,
            'target_department_id' => $deptB->id,
            'confidentiality' => ConfidentialityLevel::Secret->value,
            'issued_date' => now()->toDateString(),
            'attachments' => [$this->makePdf('secret.pdf')],
        ])->assertRedirect();

        $document = Document::query()->where('document_number', '200/TM-NB')->firstOrFail();
        $attachment = $document->attachments()->firstOrFail();

        // While in draft, clerk can update and download secret attachment
        $this->actingAs($clerk)->put(route('documents.update', $document), [
            'document_number' => '200/TM-NB',
            'title' => 'Văn bản tối mật (đã cập nhật)',
            'type' => DocumentType::Internal->value,
            'department_id' => $deptA->id,
            'target_department_id' => $deptB->id,
            'confidentiality' => ConfidentialityLevel::Secret->value,
            'issued_date' => now()->toDateString(),
        ])->assertRedirect(route('documents.show', $document));

        $downloadDraft = $this->actingAs($clerk)
            ->get(route('documents.attachments.download', [$document, $attachment]));
        $downloadDraft->assertOk();
        $downloadDraft->assertHeader('X-Content-Type-Options', 'nosniff');

        // Submit for approval
        $this->actingAs($clerk)
            ->post(route('documents.submit', $document))
            ->assertRedirect(route('documents.show', $document));

        $document->refresh();
        $this->assertSame(DocumentStatus::PendingApproval, $document->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'SUBMIT_DOC', 'target_id' => $document->id]);

        // After submit, clerk is blocked from downloading secret attachment (403 + ACCESS_DENIED)
        $this->actingAs($clerk)
            ->get(route('documents.attachments.download', [$document, $attachment]))
            ->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ACCESS_DENIED',
            'user_id' => $clerk->id,
            'target_id' => $document->id,
        ]);
    }

    public function test_tampered_attachment_returns_409_and_logs_file_integrity_failed(): void
    {
        $dept = Department::factory()->create();
        $clerk = User::factory()->clerk()->forDepartment($dept)->create();

        $this->actingAs($clerk)->post(route('documents.store'), [
            'document_number' => '301/CV-INT',
            'title' => 'Kiểm tra toàn vẹn',
            'type' => DocumentType::Outgoing->value,
            'department_id' => $dept->id,
            'confidentiality' => ConfidentialityLevel::Normal->value,
            'issued_date' => now()->toDateString(),
            'attachments' => [$this->makePdf('original.pdf')],
        ])->assertRedirect();

        $document = Document::query()->where('document_number', '301/CV-INT')->firstOrFail();
        /** @var DocumentAttachment $attachment */
        $attachment = $document->attachments()->firstOrFail();

        Storage::disk(config('document.storage_disk', 'local'))
            ->put($attachment->storage_path, '%PDF-1.4 corrupted-contents');

        $this->actingAs($clerk)
            ->get(route('documents.attachments.download', [$document, $attachment]))
            ->assertStatus(409);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'FILE_INTEGRITY_FAILED',
            'target_type' => DocumentAttachment::class,
            'target_id' => $attachment->id,
        ]);
    }
}
