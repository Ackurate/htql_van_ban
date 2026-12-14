<?php

namespace App\Policies;

use App\Enums\AssignmentStatus;
use App\Enums\ConfidentialityLevel;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\Document;
use App\Models\DocumentAssignment;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isClerk() || $user->isLeader() || $user->isStaff();
    }

    public function view(User $user, Document $document): bool
    {
        if ($user->isAdmin()) {
            return false;
        }

        if ($user->isClerk()) {
            return true;
        }

        if ($user->isLeader()) {
            if (! $user->department_id) {
                return false;
            }

            if ($document->department_id === $user->department_id && $document->status !== DocumentStatus::Draft) {
                return true;
            }

            return $document->type === DocumentType::Internal
                && $document->target_department_id === $user->department_id
                && in_array($document->status, [DocumentStatus::Approved, DocumentStatus::Archived], true);
        }

        if ($user->isStaff()) {
            if (! in_array($document->status, [DocumentStatus::Draft, DocumentStatus::Rejected], true)) {
                $isAssigned = $document->assignments()
                    ->where('user_id', $user->id)
                    ->exists();

                if ($isAssigned) {
                    return true;
                }
            }

            if (
                $user->department_id
                && $document->confidentiality === ConfidentialityLevel::Normal
                && in_array($document->status, [DocumentStatus::Approved, DocumentStatus::Archived], true)
            ) {
                if ($document->department_id === $user->department_id) {
                    return true;
                }

                if ($document->type === DocumentType::Internal && $document->target_department_id === $user->department_id) {
                    return true;
                }
            }
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isClerk();
    }

    public function update(User $user, Document $document): bool
    {
        return $user->isClerk()
            && in_array($document->status, [DocumentStatus::Draft, DocumentStatus::Rejected], true);
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->isClerk()
            && in_array($document->status, [DocumentStatus::Draft, DocumentStatus::Rejected], true);
    }

    public function submit(User $user, Document $document): bool
    {
        return $user->isClerk()
            && in_array($document->status, [DocumentStatus::Draft, DocumentStatus::Rejected], true);
    }

    public function downloadAttachment(User $user, Document $document): bool
    {
        if (! $this->view($user, $document)) {
            return false;
        }

        if (
            $user->isClerk()
            && $document->confidentiality === ConfidentialityLevel::Secret
            && ! in_array($document->status, [DocumentStatus::Draft, DocumentStatus::Rejected], true)
        ) {
            return false;
        }

        return true;
    }

    public function viewApprovalQueue(User $user): bool
    {
        return $user->isLeader();
    }

    public function approve(User $user, Document $document): bool
    {
        return $user->isLeader()
            && $user->department_id !== null
            && $document->department_id === $user->department_id
            && $document->status === DocumentStatus::PendingApproval;
    }

    public function reject(User $user, Document $document): bool
    {
        return $this->approve($user, $document);
    }

    public function process(User $user, Document $document, DocumentAssignment $assignment): bool
    {
        return $user->isStaff()
            && $assignment->user_id === $user->id
            && $assignment->document_id === $document->id
            && $document->status === DocumentStatus::Approved
            && $assignment->status !== AssignmentStatus::Completed;
    }
}
