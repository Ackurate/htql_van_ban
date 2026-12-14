<?php

namespace Tests\Feature;

use App\Enums\AssignmentPermission;
use App\Enums\AssignmentStatus;
use App\Enums\DocumentStatus;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentAssignment;
use App\Models\User;
use App\Services\AttachmentStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsTestFiles;
use Tests\TestCase;

class DocumentAuthorizationIdorTest extends TestCase
{
    use BuildsTestFiles;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('document.storage_disk', 'local'));
    }

    public function test_four_role_matrix_and_confidentiality_isolation(): void
    {
        $deptA = Department::factory()->create(['code' => 'P_A']);
        $deptB = Department::factory()->create(['code' => 'P_B']);

        $admin = User::factory()->admin()->create();
        $clerk = User::factory()->clerk()->forDepartment($deptA)->create();
        $leaderA = User::factory()->leader()->forDepartment($deptA)->create();
        $leaderB = User::factory()->leader()->forDepartment($deptB)->create();
        $staffA1 = User::factory()->staff()->forDepartment($deptA)->create();
        $staffA2 = User::factory()->staff()->forDepartment($deptA)->create();
        $staffB = User::factory()->staff()->forDepartment($deptB)->create();

        $storage = app(AttachmentStorageService::class);

        $normalA = Document::factory()->approved()->normal()->create([
            'document_number' => 'DOC-NORMAL-A',
            'department_id' => $deptA->id,
            'created_by' => $clerk->id,
            'approved_by' => $leaderA->id,
        ]);
        $normalAtt = $storage->store($this->makePdf('normal.pdf'), $normalA, $clerk);

        $confidentialA = Document::factory()->approved()->confidential()->create([
            'document_number' => 'DOC-CONF-A',
            'department_id' => $deptA->id,
            'created_by' => $clerk->id,
            'approved_by' => $leaderA->id,
        ]);
        $confAtt = $storage->store($this->makePdf('conf.pdf'), $confidentialA, $clerk);

        $secretInternal = Document::factory()->approved()->secret()->internalTo($deptB)->create([
            'document_number' => 'DOC-SECRET-AB',
            'department_id' => $deptA->id,
            'created_by' => $clerk->id,
            'approved_by' => $leaderA->id,
        ]);
        $secretAtt = $storage->store($this->makePdf('secret.pdf'), $secretInternal, $clerk);

        DocumentAssignment::create([
            'document_id' => $confidentialA->id,
            'user_id' => $staffA1->id,
            'assigned_by' => $leaderA->id,
            'permission' => AssignmentPermission::Process,
            'status' => AssignmentStatus::Pending,
        ]);

        DocumentAssignment::create([
            'document_id' => $secretInternal->id,
            'user_id' => $staffA1->id,
            'assigned_by' => $leaderA->id,
            'permission' => AssignmentPermission::Process,
            'status' => AssignmentStatus::Pending,
        ]);

        // Admin cannot access operational document routes (403 + ACCESS_DENIED)
        $this->actingAs($admin)->get(route('documents.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('documents.show', $normalA))->assertForbidden();

        // Clerk sees all in index, can download normal/confidential, but NOT approved secret
        $this->actingAs($clerk)->get(route('documents.index'))->assertOk()->assertSee('DOC-SECRET-AB');
        $this->actingAs($clerk)->get(route('documents.attachments.download', [$confidentialA, $confAtt]))->assertOk();
        $this->actingAs($clerk)->get(route('documents.attachments.download', [$secretInternal, $secretAtt]))->assertForbidden();

        // Staff A2 (same dept, unassigned): can view/download normalA, blocked from confidentialA and secretInternal
        $this->actingAs($staffA2)->get(route('documents.show', $normalA))->assertOk();
        $this->actingAs($staffA2)->get(route('documents.attachments.download', [$normalA, $normalAtt]))->assertOk();
        $this->actingAs($staffA2)->get(route('documents.show', $confidentialA))->assertForbidden();
        $this->actingAs($staffA2)->get(route('documents.attachments.download', [$confidentialA, $confAtt]))->assertForbidden();
        $this->actingAs($staffA2)->get(route('documents.show', $secretInternal))->assertForbidden();

        // Staff B (other dept, unassigned): blocked from normalA and secretInternal (even though target_department_id = B)
        $this->actingAs($staffB)->get(route('documents.show', $normalA))->assertForbidden();
        $this->actingAs($staffB)->get(route('documents.attachments.download', [$normalA, $normalAtt]))->assertForbidden();
        $this->actingAs($staffB)->get(route('documents.show', $secretInternal))->assertForbidden();

        // Leader B: blocked from normalA, allowed on approved internal doc targeting deptB
        $this->actingAs($leaderB)->get(route('documents.show', $normalA))->assertForbidden();
        $this->actingAs($leaderB)->get(route('documents.show', $secretInternal))->assertOk();

        // Assigned Staff A1: can view and download both confidentialA and secretInternal
        $this->actingAs($staffA1)->get(route('documents.show', $confidentialA))->assertOk();
        $this->actingAs($staffA1)->get(route('documents.attachments.download', [$confidentialA, $confAtt]))->assertOk();
        $this->actingAs($staffA1)->get(route('documents.show', $secretInternal))->assertOk();
        $this->actingAs($staffA1)->get(route('documents.attachments.download', [$secretInternal, $secretAtt]))->assertOk();

        $this->assertTrue(AuditLog::query()->where('action', 'ACCESS_DENIED')->exists());
    }

    public function test_mismatched_document_and_attachment_ids_return_404(): void
    {
        $dept = Department::factory()->create();
        $clerk = User::factory()->clerk()->forDepartment($dept)->create();
        $storage = app(AttachmentStorageService::class);

        $doc1 = Document::factory()->draft()->create(['department_id' => $dept->id, 'created_by' => $clerk->id]);
        $doc2 = Document::factory()->draft()->create(['department_id' => $dept->id, 'created_by' => $clerk->id]);
        $att2 = $storage->store($this->makePdf('two.pdf'), $doc2, $clerk);

        $this->actingAs($clerk)
            ->get(route('documents.attachments.download', [$doc1, $att2]))
            ->assertNotFound();
    }

    public function test_assigned_staff_first_view_marks_is_read_and_progress_completion_auto_archives(): void
    {
        $dept = Department::factory()->create();
        $clerk = User::factory()->clerk()->create();
        $leader = User::factory()->leader()->forDepartment($dept)->create();
        $staff1 = User::factory()->staff()->forDepartment($dept)->create();
        $staff2 = User::factory()->staff()->forDepartment($dept)->create();
        $otherStaff = User::factory()->staff()->forDepartment($dept)->create();

        $doc = Document::factory()->approved()->create([
            'department_id' => $dept->id,
            'created_by' => $clerk->id,
            'approved_by' => $leader->id,
        ]);

        $assign1 = DocumentAssignment::create([
            'document_id' => $doc->id,
            'user_id' => $staff1->id,
            'assigned_by' => $leader->id,
            'permission' => AssignmentPermission::Process,
            'status' => AssignmentStatus::Pending,
            'is_read' => false,
        ]);

        $assign2 = DocumentAssignment::create([
            'document_id' => $doc->id,
            'user_id' => $staff2->id,
            'assigned_by' => $leader->id,
            'permission' => AssignmentPermission::Process,
            'status' => AssignmentStatus::Pending,
            'is_read' => false,
        ]);

        // First view marks is_read and read_at
        $this->actingAs($staff1)->get(route('documents.show', $doc))->assertOk();
        $assign1->refresh();
        $this->assertTrue($assign1->is_read);
        $this->assertNotNull($assign1->read_at);

        // Unassigned staff cannot update assign1 (403 + ACCESS_DENIED)
        $this->actingAs($otherStaff)->post(route('documents.assignments.progress', [$doc, $assign1]), [
            'status' => AssignmentStatus::Completed->value,
            'progress_note' => 'Hack attempt',
        ])->assertForbidden();

        // Mismatched document/assignment returns 404
        $otherDoc = Document::factory()->approved()->create(['department_id' => $dept->id, 'created_by' => $clerk->id]);
        $this->actingAs($staff1)->post(route('documents.assignments.progress', [$otherDoc, $assign1]), [
            'status' => AssignmentStatus::Completed->value,
            'progress_note' => 'Mismatch',
        ])->assertNotFound();

        // Staff1 completes -> document remains approved until Staff2 also completes
        $this->actingAs($staff1)->post(route('documents.assignments.progress', [$doc, $assign1]), [
            'status' => AssignmentStatus::Completed->value,
            'progress_note' => 'Phần 1 xong',
        ])->assertRedirect(route('documents.show', $doc));

        $doc->refresh();
        $this->assertSame(DocumentStatus::Approved, $doc->status);

        // Staff2 moves to in_progress -> still approved
        $this->actingAs($staff2)->post(route('documents.assignments.progress', [$doc, $assign2]), [
            'status' => AssignmentStatus::InProgress->value,
            'progress_note' => 'Đang tổng hợp',
        ])->assertRedirect(route('documents.show', $doc));

        $doc->refresh();
        $this->assertSame(DocumentStatus::Approved, $doc->status);

        // Staff2 completes -> document auto-archives
        $this->actingAs($staff2)->post(route('documents.assignments.progress', [$doc, $assign2]), [
            'status' => AssignmentStatus::Completed->value,
            'progress_note' => 'Đã hoàn tất toàn bộ',
        ])->assertRedirect(route('documents.show', $doc));

        $doc->refresh();
        $this->assertSame(DocumentStatus::Archived, $doc->status);
        $this->assertNotNull($doc->completed_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'PROCESS_DOC', 'target_id' => $doc->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ARCHIVE_DOC', 'target_id' => $doc->id]);
    }
}
