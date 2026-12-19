<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Http\Requests\ApproveDocumentRequest;
use App\Http\Requests\RejectDocumentRequest;
use App\Http\Requests\UpdateAssignmentProgressRequest;
use App\Models\Document;
use App\Models\DocumentAssignment;
use App\Services\DocumentWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocumentWorkflowController extends Controller
{
    public function __construct(
        protected DocumentWorkflowService $workflowService,
    ) {}

    public function approvals(Request $request): View
    {
        $this->authorize('viewApprovalQueue', Document::class);

        $user = $request->user();

        $documents = Document::query()
            ->visibleTo($user)
            ->where('status', DocumentStatus::PendingApproval->value)
            ->where('department_id', $user->department_id)
            ->with(['department', 'targetDepartment', 'creator'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('approvals.index', [
            'documents' => $documents,
        ]);
    }

    public function approve(ApproveDocumentRequest $request, Document $document): RedirectResponse
    {
        $this->authorize('approve', $document);

        $this->workflowService->approve($document, $request->user(), $request->validated());

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Đã phê duyệt văn bản thành công.');
    }

    public function reject(RejectDocumentRequest $request, Document $document): RedirectResponse
    {
        $this->authorize('reject', $document);

        $this->workflowService->reject($document, $request->user(), $request->validated()['approval_note']);

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Đã từ chối văn bản và trả về Văn thư Trường.');
    }

    public function updateProgress(
        UpdateAssignmentProgressRequest $request,
        Document $document,
        DocumentAssignment $assignment,
    ): RedirectResponse {
        abort_unless($assignment->document_id === $document->id, 404);

        $this->authorize('process', [$document, $assignment]);

        $this->workflowService->updateProgress($assignment, $request->user(), $request->validated());

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Đã cập nhật tiến độ xử lý.');
    }
}
