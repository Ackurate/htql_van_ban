@php
    $confTone = match ($document->confidentiality?->value) {
        'secret' => 'danger',
        'confidential' => 'warning',
        default => 'neutral',
    };
    $statusTone = match ($document->status?->value) {
        'pending_approval' => 'warning',
        'approved' => 'info',
        'rejected' => 'danger',
        'archived' => 'positive',
        default => 'neutral',
    };
    $isRejected = $document->status?->value === 'rejected';
    $stepIndex = match ($document->status?->value) {
        'draft', 'rejected' => 0,
        'pending_approval' => 1,
        'approved' => 2,
        'archived' => 3,
        default => 0,
    };
    $workflowSteps = [
        ['label' => 'Bản nháp', 'desc' => 'Văn thư Trường tạo'],
        ['label' => 'Chờ duyệt', 'desc' => 'Trình lãnh đạo đơn vị'],
        ['label' => 'Đang xử lý', 'desc' => 'Phân công thực hiện'],
        ['label' => 'Hoàn thành', 'desc' => 'Lưu trữ hồ sơ'],
    ];
    $rejectHasErrors = $errors->has('approval_note') && old('assignee_ids') === null && ! old('instruction');
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a
                    href="{{ route('documents.index') }}"
                    aria-label="Quay lại danh sách văn bản"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-hairline bg-surface text-ink-secondary hover:bg-hover hover:text-ink transition-colors duration-150 ease-archival"
                >
                    <x-icon name="arrow-left" size="16" />
                </a>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-sm font-medium text-ink tabular">{{ $document->document_number }}</span>
                        <x-badge :tone="$confTone" dot>{{ $document->confidentiality?->label() }}</x-badge>
                        <x-badge :tone="$statusTone">{{ $document->status?->label() }}</x-badge>
                    </div>
                    <h1 class="mt-0.5 text-base font-medium text-ink truncate">{{ $document->title }}</h1>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @can('update', $document)
                    <a
                        href="{{ route('documents.edit', $document) }}"
                        class="inline-flex items-center gap-1.5 min-h-[38px] px-3.5 py-2 rounded-lg border border-hairline bg-surface hover:bg-hover text-sm font-medium text-ink shadow-card transition-colors duration-150 ease-archival"
                    >
                        <x-icon name="pencil" size="15" class="text-ink-muted" />
                        <span>Chỉnh sửa</span>
                    </a>
                @endcan

                @can('submit', $document)
                    <form method="POST" action="{{ route('documents.submit', $document) }}">
                        @csrf
                        <x-primary-button class="min-h-[38px]">
                            <x-icon name="send" size="15" />
                            <span>Trình duyệt</span>
                        </x-primary-button>
                    </form>
                @endcan

                @can('delete', $document)
                    <x-danger-button
                        type="button"
                        x-data=""
                        x-on:click="$dispatch('open-modal', 'confirm-delete-document')"
                        class="min-h-[38px]"
                    >
                        <x-icon name="trash-2" size="15" />
                        <span>Xóa</span>
                    </x-danger-button>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <x-alert type="success">{{ session('status') }}</x-alert>
        @endif

        {{-- Moment #2A: Document Workflow Stepper --}}
        <section class="archival-card p-5">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @foreach ($workflowSteps as $idx => $step)
                    @php
                        $isDone = ! $isRejected && $idx < $stepIndex;
                        $isCurrent = ! $isRejected && $idx === $stepIndex;
                    @endphp
                    <div class="flex items-start gap-3">
                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border text-xs font-mono font-medium tabular {{ $isDone ? 'bg-positive-soft border-hairline text-positive' : ($isCurrent ? 'bg-accent border-transparent text-accent-fg' : 'bg-raised border-hairline text-ink-muted') }}">
                            @if ($isDone)
                                <x-icon name="check" size="14" />
                            @else
                                {{ $idx + 1 }}
                            @endif
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-medium {{ $isCurrent || $isDone ? 'text-ink' : 'text-ink-muted' }}">{{ $step['label'] }}</div>
                            <div class="text-xs text-ink-muted">{{ $step['desc'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($isRejected)
                <div class="mt-4 pt-4 border-t border-hairline flex items-start gap-2.5 text-sm text-danger">
                    <x-icon name="alert-triangle" size="17" class="mt-0.5 shrink-0" />
                    <div>
                        <span class="font-medium">Văn bản bị từ chối và trả về Văn thư Trường.</span>
                        @if ($document->approval_note)
                            <span class="text-ink">Lý do: {{ $document->approval_note }}</span>
                        @endif
                    </div>
                </div>
            @endif
        </section>

        {{-- 2-Column Dossier Layout --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Main Content Column --}}
            <div class="lg:col-span-8 space-y-6">
                @if ($document->summary || $document->approval_note)
                    <section class="archival-card p-6 space-y-5">
                        @if ($document->summary)
                            <div>
                                <h2 class="text-sm font-medium text-ink-secondary mb-2">Tóm tắt nội dung</h2>
                                <p class="text-sm leading-6 text-ink whitespace-pre-line">{{ $document->summary }}</p>
                            </div>
                        @endif

                        @if ($document->approval_note)
                            <div class="{{ $document->summary ? 'pt-5 border-t border-hairline' : '' }}">
                                <h2 class="text-sm font-medium text-ink-secondary mb-2">
                                    {{ $isRejected ? 'Lý do từ chối' : 'Ý kiến chỉ đạo của Lãnh đạo' }}
                                </h2>
                                <p class="text-sm leading-6 text-ink whitespace-pre-line">{{ $document->approval_note }}</p>
                            </div>
                        @endif
                    </section>
                @endif

                {{-- Moment #2B: Attachments + SHA-256 Verification Cards --}}
                <section class="archival-card overflow-hidden">
                    <div class="px-6 py-4 border-b border-hairline flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <x-icon name="shield-check" size="18" class="text-accent-text" />
                            <h2 class="text-base font-medium text-ink">Tệp đính kèm và chứng thực SHA-256</h2>
                        </div>
                        <span class="font-mono text-xs text-ink-muted tabular">{{ $document->attachments->count() }} tệp</span>
                    </div>

                    @if ($document->attachments->isEmpty())
                        <div class="p-6 text-sm text-ink-secondary">Chưa có tệp đính kèm cho văn bản này.</div>
                    @else
                        <ul class="divide-y divide-hairline">
                            @foreach ($document->attachments as $attachment)
                                @php
                                    $ext = strtoupper(pathinfo($attachment->original_name, PATHINFO_EXTENSION) ?: 'FILE');
                                @endphp
                                <li class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-start gap-3.5 min-w-0">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-raised border border-hairline font-mono text-xs font-medium text-ink-secondary">
                                            {{ $ext }}
                                        </div>
                                        <div class="min-w-0 space-y-1">
                                            <div class="font-medium text-sm text-ink break-all">{{ $attachment->original_name }}</div>
                                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-secondary">
                                                <span class="tabular">{{ number_format($attachment->file_size / 1024, 1) }} KB</span>
                                                <span class="text-ink-muted">·</span>
                                                <span x-data="{ copied: false }" class="inline-flex items-center gap-1.5">
                                                    <span class="text-ink-muted">SHA-256:</span>
                                                    <code class="rounded bg-raised px-1.5 py-0.5 font-mono text-[11px] text-ink tabular">
                                                        {{ substr($attachment->file_hash, 0, 16) }}…
                                                    </code>
                                                    <button
                                                        type="button"
                                                        x-on:click="navigator.clipboard?.writeText(@js($attachment->file_hash)); copied = true; setTimeout(() => copied = false, 1800)"
                                                        class="inline-flex items-center gap-1 text-xs text-accent-text hover:underline"
                                                        title="Sao chép đầy đủ mã băm SHA-256"
                                                    >
                                                        <span x-show="!copied" class="inline-flex items-center gap-1">
                                                            <x-icon name="copy" size="12" />
                                                            <span>Sao chép</span>
                                                        </span>
                                                        <span x-show="copied" class="inline-flex items-center gap-1 text-positive" style="display: none;">
                                                            <x-icon name="check" size="12" />
                                                            <span>Đã sao chép</span>
                                                        </span>
                                                    </button>
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="shrink-0">
                                        @can('downloadAttachment', $document)
                                            <a
                                                href="{{ route('documents.attachments.download', [$document, $attachment]) }}"
                                                class="inline-flex items-center gap-1.5 min-h-[38px] px-3.5 py-2 rounded-lg border border-hairline bg-surface hover:bg-hover text-xs font-medium text-accent-text transition-colors duration-150 ease-archival"
                                            >
                                                <x-icon name="download" size="15" />
                                                <span>Tải xuống</span>
                                            </a>
                                        @else
                                            <x-badge tone="neutral">
                                                <x-icon name="lock" size="13" />
                                                <span>Không có quyền tải</span>
                                            </x-badge>
                                        @endcan
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- Leader Approve / Reject Panel --}}
                @can('approve', $document)
                    <section
                        class="archival-card overflow-hidden"
                        x-data="{ decisionTab: @js($rejectHasErrors ? 'reject' : 'approve'), staffQuery: '' }"
                    >
                        <div class="px-6 pt-4 border-b border-hairline flex items-center gap-2">
                            <button
                                type="button"
                                x-on:click="decisionTab = 'approve'"
                                :class="decisionTab === 'approve' ? 'border-accent text-ink' : 'border-transparent text-ink-secondary hover:text-ink'"
                                class="pb-3 px-1 border-b-2 text-sm font-medium transition-colors duration-150 ease-archival"
                            >
                                Phê duyệt và giao xử lý
                            </button>
                            <button
                                type="button"
                                x-on:click="decisionTab = 'reject'"
                                :class="decisionTab === 'reject' ? 'border-danger text-danger' : 'border-transparent text-ink-secondary hover:text-ink'"
                                class="pb-3 px-3 border-b-2 text-sm font-medium transition-colors duration-150 ease-archival"
                            >
                                Từ chối văn bản
                            </button>
                        </div>

                        <div x-show="decisionTab === 'approve'" class="p-6">
                            <form method="POST" action="{{ route('documents.approve', $document) }}" class="space-y-4">
                                @csrf
                                <div>
                                    <x-input-label for="approval_note" value="Ý kiến chỉ đạo" />
                                    <textarea
                                        id="approval_note"
                                        name="approval_note"
                                        rows="3"
                                        placeholder="Nhập ý kiến chỉ đạo chung (nếu có)..."
                                        class="w-full rounded-lg border border-line-strong bg-surface text-ink text-sm px-3 py-2"
                                    >{{ old('approval_note') }}</textarea>
                                    <x-input-error :messages="$errors->get('approval_note')" />
                                </div>

                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <label class="block text-[13px] font-medium text-ink-secondary">
                                            Phân công cán bộ / giảng viên (bỏ trống nếu chỉ lưu hành/thông báo)
                                        </label>
                                    </div>

                                    @if ($staffCandidates->isNotEmpty())
                                        <div class="mb-2 relative">
                                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-muted">
                                                <x-icon name="search" size="14" />
                                            </span>
                                            <input
                                                type="text"
                                                x-model="staffQuery"
                                                placeholder="Tìm nhanh cán bộ, giảng viên theo tên hoặc mã đơn vị"
                                                class="min-h-[36px] w-full rounded-lg border border-hairline bg-raised/50 text-sm !pl-9 pr-3 py-1.5"
                                            />
                                        </div>
                                    @endif

                                    <div class="max-h-48 overflow-y-auto rounded-lg border border-line-strong divide-y divide-hairline bg-surface">
                                        @forelse ($staffCandidates as $staff)
                                            @php
                                                $searchText = mb_strtolower($staff->name . ' ' . ($staff->department?->code ?? ''));
                                                $isChecked = collect(old('assignee_ids', []))->contains($staff->id);
                                            @endphp
                                            <label
                                                x-show="staffQuery.trim() === '' || @js($searchText).includes(staffQuery.trim().toLowerCase())"
                                                class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-sm hover:bg-hover cursor-pointer"
                                            >
                                                <span class="flex items-center gap-2.5 min-w-0">
                                                    <input
                                                        type="checkbox"
                                                        name="assignee_ids[]"
                                                        value="{{ $staff->id }}"
                                                        @checked($isChecked)
                                                        class="h-4 w-4 rounded border-line-strong"
                                                    />
                                                    <span class="text-ink truncate">{{ $staff->name }}</span>
                                                </span>
                                                <span class="font-mono text-xs text-ink-muted shrink-0">{{ $staff->department?->code ?? 'N/A' }}</span>
                                            </label>
                                        @empty
                                            <div class="px-3.5 py-3 text-xs text-ink-muted">Chưa có cán bộ / giảng viên khả dụng.</div>
                                        @endforelse
                                    </div>
                                    <x-input-error :messages="$errors->get('assignee_ids')" />
                                    @foreach ($errors->get('assignee_ids.*') as $messages)
                                        <x-input-error :messages="$messages" />
                                    @endforeach
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <x-input-label for="permission" value="Quyền hạn giao việc" />
                                        <select id="permission" name="permission" class="min-h-[42px] w-full">
                                            <option value="process" @selected(old('permission', 'process') === 'process')>Xử lý</option>
                                            <option value="view" @selected(old('permission') === 'view')>Chỉ xem</option>
                                        </select>
                                    </div>
                                    <div>
                                        <x-input-label for="instruction" value="Ghi chú giao việc" />
                                        <x-text-input id="instruction" name="instruction" type="text" class="w-full" :value="old('instruction')" placeholder="Yêu cầu cụ thể cho người nhận" />
                                    </div>
                                </div>

                                <div class="pt-2">
                                    <x-primary-button>
                                        <x-icon name="check-circle" size="16" />
                                        <span>Phê duyệt văn bản</span>
                                    </x-primary-button>
                                </div>
                            </form>
                        </div>

                        <div x-show="decisionTab === 'reject'" class="p-6" style="display: none;">
                            <form method="POST" action="{{ route('documents.reject', $document) }}" class="space-y-4">
                                @csrf
                                <div>
                                    <x-input-label for="reject_note" value="Lý do từ chối (bắt buộc)" />
                                    <textarea
                                        id="reject_note"
                                        name="approval_note"
                                        rows="4"
                                        required
                                        placeholder="Nêu rõ lý do để Văn thư Trường điều chỉnh hoặc bổ sung hồ sơ..."
                                        class="w-full rounded-lg border border-line-strong bg-surface text-ink text-sm px-3 py-2"
                                    >{{ old('approval_note') }}</textarea>
                                    <x-input-error :messages="$errors->get('approval_note')" />
                                </div>

                                <x-danger-button>
                                    <x-icon name="x" size="16" />
                                    <span>Từ chối và trả về Văn thư Trường</span>
                                </x-danger-button>
                            </form>
                        </div>
                    </section>
                @endcan

                {{-- Assignments & Progress --}}
                @if ($document->assignments->isNotEmpty())
                    <section class="archival-card overflow-hidden">
                        <div class="px-6 py-4 border-b border-hairline flex items-center justify-between gap-3">
                            <h2 class="text-base font-medium text-ink">Phân công và tiến độ xử lý</h2>
                            <span class="font-mono text-xs text-ink-muted tabular">{{ $document->assignments->count() }} người</span>
                        </div>

                        <div class="divide-y divide-hairline">
                            @foreach ($document->assignments as $assignment)
                                @php
                                    $assignTone = match ($assignment->status?->value) {
                                        'completed' => 'positive',
                                        'in_progress' => 'info',
                                        default => 'neutral',
                                    };
                                @endphp
                                <div class="p-5 space-y-4">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-medium text-sm text-ink">{{ $assignment->user?->name }}</span>
                                                <span class="font-mono text-xs text-ink-muted">{{ $assignment->user?->department?->code ?? '-' }}</span>
                                                <x-badge tone="neutral">{{ $assignment->permission?->label() }}</x-badge>
                                            </div>
                                            @if ($assignment->instruction)
                                                <p class="mt-1 text-[13px] text-ink-secondary">Chỉ đạo: {{ $assignment->instruction }}</p>
                                            @endif
                                            @if ($assignment->progress_note)
                                                <p class="mt-1 text-[13px] text-ink">Kết quả: {{ $assignment->progress_note }}</p>
                                            @endif
                                        </div>

                                        <div class="flex items-center gap-2">
                                            @if ($assignment->is_read)
                                                <x-badge tone="positive" dot>Đã xem</x-badge>
                                            @else
                                                <x-badge tone="neutral" dot>Chưa xem</x-badge>
                                            @endif
                                            <x-badge :tone="$assignTone">{{ $assignment->status?->label() }}</x-badge>
                                        </div>
                                    </div>

                                    @can('process', [$document, $assignment])
                                        <form
                                            method="POST"
                                            action="{{ route('documents.assignments.progress', [$document, $assignment]) }}"
                                            class="rounded-xl border border-hairline bg-raised/60 p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end"
                                        >
                                            @csrf
                                            <div class="md:col-span-3">
                                                <x-input-label for="status_{{ $assignment->id }}" value="Cập nhật trạng thái" />
                                                <select id="status_{{ $assignment->id }}" name="status" class="min-h-[40px] w-full">
                                                    <option value="in_progress" @selected($assignment->status?->value === 'in_progress')>Đang xử lý</option>
                                                    <option value="completed">Hoàn thành</option>
                                                </select>
                                            </div>
                                            <div class="md:col-span-6">
                                                <x-input-label for="progress_note_{{ $assignment->id }}" value="Báo cáo kết quả (bắt buộc khi Hoàn thành)" />
                                                <x-text-input
                                                    id="progress_note_{{ $assignment->id }}"
                                                    name="progress_note"
                                                    type="text"
                                                    class="w-full min-h-[40px]"
                                                    :value="old('progress_note', $assignment->progress_note)"
                                                    placeholder="Nhập nội dung kết quả thực hiện..."
                                                />
                                                <x-input-error :messages="$errors->get('progress_note')" />
                                            </div>
                                            <div class="md:col-span-3">
                                                <x-primary-button class="w-full">Lưu tiến độ</x-primary-button>
                                            </div>
                                        </form>
                                    @endcan
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            {{-- Metadata Sidebar Column --}}
            <aside class="lg:col-span-4 archival-card p-6 lg:sticky lg:top-[84px]">
                <h2 class="text-base font-medium text-ink mb-4">Thông tin hồ sơ</h2>

                <dl class="divide-y divide-hairline text-sm">
                    <div class="py-3 flex items-start justify-between gap-4">
                        <dt class="text-ink-secondary">Loại văn bản</dt>
                        <dd class="font-medium text-ink text-right">{{ $document->type?->label() }}</dd>
                    </div>
                    <div class="py-3 flex items-start justify-between gap-4">
                        <dt class="text-ink-secondary">Đơn vị chủ trì</dt>
                        <dd class="font-medium text-ink text-right">{{ $document->department?->name ?? '-' }}</dd>
                    </div>
                    <div class="py-3 flex items-start justify-between gap-4">
                        <dt class="text-ink-secondary">Đơn vị nhận (nội bộ)</dt>
                        <dd class="font-medium text-ink text-right">{{ $document->targetDepartment?->name ?? '-' }}</dd>
                    </div>
                    <div class="py-3 flex items-start justify-between gap-4">
                        <dt class="text-ink-secondary">Ngày ban hành</dt>
                        <dd class="font-mono text-ink text-right tabular">{{ $document->issued_date?->format('d/m/Y') }}</dd>
                    </div>
                    <div class="py-3 flex items-start justify-between gap-4">
                        <dt class="text-ink-secondary">Hạn xử lý</dt>
                        <dd class="font-mono text-ink text-right tabular">{{ $document->deadline?->format('d/m/Y') ?? 'Không có' }}</dd>
                    </div>
                    <div class="py-3 flex items-start justify-between gap-4">
                        <dt class="text-ink-secondary">Người lập</dt>
                        <dd class="font-medium text-ink text-right">{{ $document->creator?->name }}</dd>
                    </div>
                    <div class="py-3 flex items-start justify-between gap-4">
                        <dt class="text-ink-secondary">Lãnh đạo đơn vị duyệt</dt>
                        <dd class="font-medium text-ink text-right">{{ $document->approver?->name ?? '-' }}</dd>
                    </div>
                </dl>
            </aside>
        </div>
    </div>

    @can('delete', $document)
        <x-modal name="confirm-delete-document" maxWidth="md" focusable>
            <form method="POST" action="{{ route('documents.destroy', $document) }}" class="p-6 space-y-4">
                @csrf
                @method('DELETE')

                <div class="flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-danger-soft text-danger">
                        <x-icon name="trash-2" size="18" />
                    </div>
                    <div>
                        <h3 class="text-base font-medium text-ink">Xác nhận xóa văn bản</h3>
                        <p class="mt-1 text-sm text-ink-secondary">
                            Bạn chắc chắn muốn xóa văn bản <span class="font-mono font-medium text-ink">{{ $document->document_number }}</span>? Thao tác này sẽ được ghi vào nhật ký kiểm toán.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-secondary-button x-on:click="$dispatch('close')">Hủy</x-secondary-button>
                    <x-danger-button>Xác nhận xóa</x-danger-button>
                </div>
            </form>
        </x-modal>
    @endcan
</x-app-layout>
