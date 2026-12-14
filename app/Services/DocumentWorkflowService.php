<?php

namespace App\Services;

use App\Enums\AssignmentPermission;
use App\Enums\AssignmentStatus;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

class DocumentWorkflowService
{
    public function __construct(
        protected AuditLogService $auditLogService,
    ) {}

    public function submit(Document $document, User $actor): Document
    {
        if (! in_array($document->status, [DocumentStatus::Draft, DocumentStatus::Rejected], true)) {
            throw new LogicException('Chỉ văn bản ở trạng thái Bản nháp hoặc Từ chối mới có thể trình duyệt.');
        }

        return DB::transaction(function () use ($document, $actor): Document {
            $oldStatus = $document->status->value;

            $document->update([
                'status' => DocumentStatus::PendingApproval,
            ]);

            $this->auditLogService->record(
                action: 'SUBMIT_DOC',
                target: $document,
                old: ['status' => $oldStatus],
                new: ['status' => DocumentStatus::PendingApproval->value],
                actor: $actor,
            );

            return $document->refresh();
        });
    }

    /**
     * @param  array{approval_note?: ?string, assignee_ids?: list<int|string>, instruction?: ?string, permission?: ?string}  $data
     */
    public function approve(Document $document, User $leader, array $data): Document
    {
        if ($document->status !== DocumentStatus::PendingApproval) {
            throw new LogicException('Chỉ văn bản đang chờ duyệt mới có thể phê duyệt.');
        }

        return DB::transaction(function () use ($document, $leader, $data): Document {
            $oldStatus = $document->status->value;
            $assigneeIds = array_values(array_unique(array_filter(array_map('intval', $data['assignee_ids'] ?? []))));
            $approvalNote = $data['approval_note'] ?? null;
            $instruction = $data['instruction'] ?? null;
            $permission = $data['permission'] ?? AssignmentPermission::Process->value;

            $hasAssignees = count($assigneeIds) > 0;
            $newStatus = $hasAssignees ? DocumentStatus::Approved : DocumentStatus::Archived;

            $document->update([
                'status' => $newStatus,
                'approved_by' => $leader->id,
                'approved_at' => now(),
                'approval_note' => $approvalNote,
                'completed_at' => $hasAssignees ? null : now(),
            ]);

            $this->auditLogService->record(
                action: 'APPROVE_DOC',
                target: $document,
                old: ['status' => $oldStatus],
                new: [
                    'status' => $newStatus->value,
                    'approval_note' => $approvalNote,
                    'assignee_count' => count($assigneeIds),
                ],
                actor: $leader,
            );

            foreach ($assigneeIds as $staffId) {
                $assignment = DocumentAssignment::query()->updateOrCreate(
                    [
                        'document_id' => $document->id,
                        'user_id' => $staffId,
                    ],
                    [
                        'assigned_by' => $leader->id,
                        'permission' => $permission,
                        'instruction' => $instruction,
                        'status' => AssignmentStatus::Pending,
                        'progress_note' => null,
                        'completed_at' => null,
                        'is_read' => false,
                        'read_at' => null,
                    ]
                );

                $this->auditLogService->record(
                    action: 'ASSIGN_DOC',
                    target: $document,
                    new: [
                        'assignment_id' => $assignment->id,
                        'assignee_id' => $staffId,
                        'permission' => $permission,
                        'instruction' => $instruction,
                    ],
                    actor: $leader,
                );
            }

            return $document->refresh();
        });
    }

    public function reject(Document $document, User $leader, string $reason): Document
    {
        if ($document->status !== DocumentStatus::PendingApproval) {
            throw new LogicException('Chỉ văn bản đang chờ duyệt mới có thể từ chối.');
        }

        return DB::transaction(function () use ($document, $leader, $reason): Document {
            $oldStatus = $document->status->value;

            $document->update([
                'status' => DocumentStatus::Rejected,
                'approved_by' => $leader->id,
                'approved_at' => now(),
                'approval_note' => $reason,
            ]);

            $this->auditLogService->record(
                action: 'REJECT_DOC',
                target: $document,
                old: ['status' => $oldStatus],
                new: [
                    'status' => DocumentStatus::Rejected->value,
                    'approval_note' => $reason,
                ],
                actor: $leader,
            );

            return $document->refresh();
        });
    }

    /**
     * @param  array{status: string, progress_note?: ?string}  $data
     */
    public function updateProgress(DocumentAssignment $assignment, User $staff, array $data): DocumentAssignment
    {
        $document = $assignment->document;

        if ($document->status !== DocumentStatus::Approved) {
            throw new LogicException('Chỉ có thể cập nhật tiến độ cho văn bản đang xử lý.');
        }

        return DB::transaction(function () use ($assignment, $document, $staff, $data): DocumentAssignment {
            $oldStatus = $assignment->status->value;
            $newStatus = AssignmentStatus::from($data['status']);
            $isCompleted = $newStatus === AssignmentStatus::Completed;

            $assignment->update([
                'status' => $newStatus,
                'progress_note' => $data['progress_note'] ?? $assignment->progress_note,
                'completed_at' => $isCompleted ? now() : null,
            ]);

            $this->auditLogService->record(
                action: 'PROCESS_DOC',
                target: $document,
                old: ['assignment_status' => $oldStatus],
                new: [
                    'assignment_id' => $assignment->id,
                    'assignment_status' => $newStatus->value,
                    'progress_note' => $assignment->progress_note,
                ],
                actor: $staff,
            );

            $hasIncomplete = $document->assignments()
                ->where('status', '!=', AssignmentStatus::Completed->value)
                ->exists();

            if (! $hasIncomplete) {
                $docOldStatus = $document->status->value;
                $document->update([
                    'status' => DocumentStatus::Archived,
                    'completed_at' => now(),
                ]);

                $this->auditLogService->record(
                    action: 'ARCHIVE_DOC',
                    target: $document,
                    old: ['status' => $docOldStatus],
                    new: ['status' => DocumentStatus::Archived->value],
                    actor: $staff,
                );
            }

            return $assignment->refresh();
        });
    }
}
