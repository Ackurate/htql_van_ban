<?php

namespace App\Http\Controllers;

use App\Enums\ConfidentialityLevel;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\UserRole;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Requests\UpdateDocumentRequest;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\User;
use App\Services\AttachmentStorageService;
use App\Services\AuditLogService;
use App\Services\DocumentWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(
        protected AttachmentStorageService $attachmentStorage,
        protected AuditLogService $auditLogService,
        protected DocumentWorkflowService $workflowService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Document::class);

        $user = $request->user();
        $query = Document::query()
            ->visibleTo($user)
            ->with(['department', 'targetDepartment', 'creator']);

        if ($type = $request->string('type')->toString()) {
            $query->where('type', $type);
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($confidentiality = $request->string('confidentiality')->toString()) {
            $query->where('confidentiality', $confidentiality);
        }

        if ($departmentId = $request->integer('department_id')) {
            $query->where(function ($q) use ($departmentId): void {
                $q->where('department_id', $departmentId)
                    ->orWhere('target_department_id', $departmentId);
            });
        }

        if ($request->string('assigned')->toString() === 'me') {
            $query->whereHas('assignments', function ($q) use ($user): void {
                $q->where('user_id', $user->id);
            });
        }

        if ($search = trim($request->string('q')->toString())) {
            $query->where(function ($q) use ($search): void {
                $q->where('document_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            });
        }

        $documents = $query->latest()->paginate(15)->withQueryString();

        return view('documents.index', [
            'documents' => $documents,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
            'types' => DocumentType::cases(),
            'statuses' => DocumentStatus::cases(),
            'confidentialities' => ConfidentialityLevel::cases(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Document::class);

        return view('documents.create', [
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
            'types' => DocumentType::cases(),
            'confidentialities' => ConfidentialityLevel::cases(),
        ]);
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $this->authorize('create', Document::class);

        $user = $request->user();
        $validated = $request->validated();

        $document = DB::transaction(function () use ($request, $user, $validated): Document {
            $document = Document::create([
                'document_number' => $validated['document_number'],
                'title' => $validated['title'],
                'summary' => $validated['summary'] ?? null,
                'type' => $validated['type'],
                'department_id' => $validated['department_id'],
                'target_department_id' => $validated['type'] === DocumentType::Internal->value
                    ? ($validated['target_department_id'] ?? null)
                    : null,
                'confidentiality' => $validated['confidentiality'],
                'status' => DocumentStatus::Draft,
                'issued_date' => $validated['issued_date'],
                'deadline' => $validated['deadline'] ?? null,
                'created_by' => $user->id,
            ]);

            $this->auditLogService->record(
                action: 'CREATE_DOC',
                target: $document,
                new: [
                    'document_number' => $document->document_number,
                    'title' => $document->title,
                    'type' => $document->type->value,
                    'confidentiality' => $document->confidentiality->value,
                    'department_id' => $document->department_id,
                    'status' => $document->status->value,
                ],
                actor: $user,
            );

            foreach ($request->file('attachments', []) as $file) {
                $attachment = $this->attachmentStorage->store($file, $document, $user);

                $this->auditLogService->record(
                    action: 'UPLOAD_FILE',
                    target: $attachment,
                    new: [
                        'document_id' => $document->id,
                        'original_name' => $attachment->original_name,
                        'mime_type' => $attachment->mime_type,
                        'file_size' => $attachment->file_size,
                        'file_hash' => $attachment->file_hash,
                    ],
                    actor: $user,
                );
            }

            if ($request->boolean('submit_now')) {
                $document = $this->workflowService->submit($document, $user);
            }

            return $document;
        });

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Đã lưu văn bản thành công.');
    }

    public function show(Request $request, Document $document): View
    {
        $this->authorize('view', $document);

        $user = $request->user();
        $document->load([
            'department',
            'targetDepartment',
            'creator',
            'approver',
            'attachments.uploader',
            'assignments.user.department',
            'assignments.assignedBy',
        ]);

        if ($user->isStaff()) {
            $myAssignment = $document->assignments->firstWhere('user_id', $user->id);
            if ($myAssignment && ! $myAssignment->is_read) {
                $myAssignment->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);
            }
        }

        $this->auditLogService->record(
            action: 'VIEW_DOC',
            target: $document,
            new: ['document_number' => $document->document_number],
            actor: $user,
        );

        $staffCandidates = $user->can('approve', $document)
            ? User::query()
                ->where('role', UserRole::Staff->value)
                ->where('is_active', true)
                ->with('department')
                ->orderBy('name')
                ->get()
            : collect();

        return view('documents.show', [
            'document' => $document,
            'staffCandidates' => $staffCandidates,
        ]);
    }

    public function edit(Document $document): View
    {
        $this->authorize('update', $document);

        $document->load('attachments');

        return view('documents.edit', [
            'document' => $document,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
            'types' => DocumentType::cases(),
            'confidentialities' => ConfidentialityLevel::cases(),
        ]);
    }

    public function update(UpdateDocumentRequest $request, Document $document): RedirectResponse
    {
        $this->authorize('update', $document);

        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($request, $document, $user, $validated): void {
            $oldValues = [
                'document_number' => $document->document_number,
                'title' => $document->title,
                'type' => $document->type->value,
                'department_id' => $document->department_id,
                'target_department_id' => $document->target_department_id,
                'confidentiality' => $document->confidentiality->value,
            ];

            $document->update([
                'document_number' => $validated['document_number'],
                'title' => $validated['title'],
                'summary' => $validated['summary'] ?? null,
                'type' => $validated['type'],
                'department_id' => $validated['department_id'],
                'target_department_id' => $validated['type'] === DocumentType::Internal->value
                    ? ($validated['target_department_id'] ?? null)
                    : null,
                'confidentiality' => $validated['confidentiality'],
                'issued_date' => $validated['issued_date'],
                'deadline' => $validated['deadline'] ?? null,
            ]);

            $this->auditLogService->record(
                action: 'UPDATE_DOC',
                target: $document,
                old: $oldValues,
                new: [
                    'document_number' => $document->document_number,
                    'title' => $document->title,
                    'type' => $document->type->value,
                    'department_id' => $document->department_id,
                    'target_department_id' => $document->target_department_id,
                    'confidentiality' => $document->confidentiality->value,
                ],
                actor: $user,
            );

            foreach ($request->file('attachments', []) as $file) {
                $attachment = $this->attachmentStorage->store($file, $document, $user);

                $this->auditLogService->record(
                    action: 'UPLOAD_FILE',
                    target: $attachment,
                    new: [
                        'document_id' => $document->id,
                        'original_name' => $attachment->original_name,
                        'mime_type' => $attachment->mime_type,
                        'file_size' => $attachment->file_size,
                        'file_hash' => $attachment->file_hash,
                    ],
                    actor: $user,
                );
            }
        });

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Đã cập nhật văn bản thành công.');
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('delete', $document);

        $user = $request->user();

        DB::transaction(function () use ($document, $user): void {
            $this->auditLogService->record(
                action: 'DELETE_DOC',
                target: $document,
                old: [
                    'document_number' => $document->document_number,
                    'status' => $document->status->value,
                ],
                actor: $user,
            );

            $document->delete();
        });

        return redirect()
            ->route('documents.index')
            ->with('status', 'Đã xóa văn bản.');
    }

    public function submit(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('submit', $document);

        $this->workflowService->submit($document, $request->user());

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Đã trình duyệt văn bản.');
    }

    public function downloadAttachment(Request $request, Document $document, DocumentAttachment $attachment): StreamedResponse
    {
        abort_unless($attachment->document_id === $document->id, 404);

        $this->authorize('downloadAttachment', $document);

        $user = $request->user();

        if (! $this->attachmentStorage->verifyIntegrity($attachment)) {
            $this->auditLogService->record(
                action: 'FILE_INTEGRITY_FAILED',
                target: $attachment,
                new: [
                    'document_id' => $document->id,
                    'storage_path' => $attachment->storage_path,
                    'expected_hash' => $attachment->file_hash,
                ],
                actor: $user,
            );

            abort(409, 'Tệp đính kèm không đạt kiểm tra toàn vẹn SHA-256 hoặc không tồn tại.');
        }

        $this->auditLogService->record(
            action: 'DOWNLOAD_FILE',
            target: $attachment,
            new: [
                'document_id' => $document->id,
                'original_name' => $attachment->original_name,
                'file_hash' => $attachment->file_hash,
            ],
            actor: $user,
        );

        return $this->attachmentStorage->stream($attachment);
    }
}
