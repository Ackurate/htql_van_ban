<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Enums\DocumentStatus;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentApprovalAndAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_leader_approval_queue_is_isolated_to_their_department(): void
    {
        $deptA = Department::factory()->create(['code' => 'P_A']);
        $deptB = Department::factory()->create(['code' => 'P_B']);
        $clerk = User::factory()->clerk()->create();
        $leaderA = User::factory()->leader()->forDepartment($deptA)->create();

        $docA = Document::factory()->pendingApproval()->create([
            'document_number' => 'QA-001',
            'title' => 'Văn bản phòng A',
            'department_id' => $deptA->id,
            'created_by' => $clerk->id,
        ]);

        $docB = Document::factory()->pendingApproval()->create([
            'document_number' => 'QB-001',
            'title' => 'Văn bản phòng B',
            'department_id' => $deptB->id,
            'created_by' => $clerk->id,
        ]);

        $draftA = Document::factory()->draft()->create([
            'document_number' => 'QA-DRAFT',
            'title' => 'Bản nháp phòng A',
            'department_id' => $deptA->id,
            'created_by' => $clerk->id,
        ]);

        $response = $this->actingAs($leaderA)->get(route('approvals.index'));
        $response->assertOk();
        $response->assertSee('QA-001');
        $response->assertDontSee('QB-001');
        $response->assertDontSee('QA-DRAFT');
    }

    public function test_leader_can_approve_and_assign_multiple_staff_moving_document_to_approved(): void
    {
        $deptA = Department::factory()->create();
        $clerk = User::factory()->clerk()->create();
        $leaderA = User::factory()->leader()->forDepartment($deptA)->create();
        $staff1 = User::factory()->staff()->forDepartment($deptA)->create();
        $staff2 = User::factory()->staff()->forDepartment($deptA)->create();

        $document = Document::factory()->pendingApproval()->create([
            'department_id' => $deptA->id,
            'created_by' => $clerk->id,
        ]);

        $response = $this->actingAs($leaderA)->post(route('documents.approve', $document), [
            'approval_note' => 'Đồng ý triển khai khẩn trương',
            'assignee_ids' => [$staff1->id, $staff2->id],
            'instruction' => 'Báo cáo trước thứ Sáu',
            'permission' => 'process',
        ]);

        $response->assertRedirect(route('documents.show', $document));

        $document->refresh();
        $this->assertSame(DocumentStatus::Approved, $document->status);
        $this->assertSame($leaderA->id, $document->approved_by);
        $this->assertSame('Đồng ý triển khai khẩn trương', $document->approval_note);

        $this->assertCount(2, $document->assignments);
        $this->assertDatabaseHas('document_assignments', [
            'document_id' => $document->id,
            'user_id' => $staff1->id,
            'status' => AssignmentStatus::Pending->value,
            'instruction' => 'Báo cáo trước thứ Sáu',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'APPROVE_DOC', 'target_id' => $document->id]);
        $this->assertSame(2, $document->assignments()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'ASSIGN_DOC', 'target_id' => $document->id]);
    }

    public function test_leader_approving_without_assignees_transitions_document_to_archived(): void
    {
        $deptA = Department::factory()->create();
        $clerk = User::factory()->clerk()->create();
        $leaderA = User::factory()->leader()->forDepartment($deptA)->create();

        $document = Document::factory()->pendingApproval()->create([
            'department_id' => $deptA->id,
            'created_by' => $clerk->id,
        ]);

        $this->actingAs($leaderA)->post(route('documents.approve', $document), [
            'approval_note' => 'Lưu hành thông báo chung',
            'assignee_ids' => [],
        ])->assertRedirect(route('documents.show', $document));

        $document->refresh();
        $this->assertSame(DocumentStatus::Archived, $document->status);
        $this->assertNotNull($document->completed_at);
        $this->assertSame(0, DocumentAssignment::query()->where('document_id', $document->id)->count());
    }

    public function test_leader_reject_requires_approval_note_and_sets_rejected_status(): void
    {
        $deptA = Department::factory()->create();
        $clerk = User::factory()->clerk()->create();
        $leaderA = User::factory()->leader()->forDepartment($deptA)->create();

        $document = Document::factory()->pendingApproval()->create([
            'department_id' => $deptA->id,
            'created_by' => $clerk->id,
        ]);

        $this->actingAs($leaderA)->post(route('documents.reject', $document), [
            'approval_note' => '',
        ])->assertSessionHasErrors('approval_note');

        $this->actingAs($leaderA)->post(route('documents.reject', $document), [
            'approval_note' => 'Thiếu chữ ký nháy của văn thư',
        ])->assertRedirect(route('documents.show', $document));

        $document->refresh();
        $this->assertSame(DocumentStatus::Rejected, $document->status);
        $this->assertSame('Thiếu chữ ký nháy của văn thư', $document->approval_note);
        $this->assertDatabaseHas('audit_logs', ['action' => 'REJECT_DOC', 'target_id' => $document->id]);
    }

    public function test_leader_cannot_approve_or_reject_document_from_another_department(): void
    {
        $deptA = Department::factory()->create();
        $deptB = Department::factory()->create();
        $clerk = User::factory()->clerk()->create();
        $leaderA = User::factory()->leader()->forDepartment($deptA)->create();

        $docB = Document::factory()->pendingApproval()->create([
            'department_id' => $deptB->id,
            'created_by' => $clerk->id,
        ]);

        $this->actingAs($leaderA)
            ->post(route('documents.approve', $docB), ['approval_note' => 'Test'])
            ->assertForbidden();

        $this->actingAs($leaderA)
            ->post(route('documents.reject', $docB), ['approval_note' => 'Test reject'])
            ->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ACCESS_DENIED',
            'user_id' => $leaderA->id,
            'target_id' => $docB->id,
        ]);
    }
}
