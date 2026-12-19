<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-lg font-medium text-ink truncate">
                    {{ request('assigned') === 'me' ? 'Văn bản được giao cho tôi' : 'Danh sách Văn bản' }}
                </h1>
                <p class="text-xs text-ink-secondary tabular">
                    Tổng cộng {{ number_format($documents->total()) }} hồ sơ trong phạm vi truy cập
                </p>
            </div>

            @can('create', App\Models\Document::class)
                <a
                    href="{{ route('documents.create') }}"
                    class="inline-flex items-center gap-2 min-h-[38px] px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover text-accent-fg text-sm font-medium transition-[background-color,transform] duration-150 ease-archival active:scale-[0.98]"
                >
                    <x-icon name="plus" size="16" />
                    <span>Tiếp nhận văn bản</span>
                </a>
            @endcan
        </div>
    </x-slot>

    @php
        $hasActiveFilters = request()->filled('q')
            || request()->filled('type')
            || request()->filled('status')
            || request()->filled('confidentiality')
            || request()->filled('department_id')
            || request('assigned') === 'me';
    @endphp

    <div class="space-y-6">
        @if (session('status'))
            <x-alert type="success">{{ session('status') }}</x-alert>
        @endif

        {{-- Filter Card --}}
        <form method="GET" action="{{ route('documents.index') }}" class="archival-card p-4 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <div class="md:col-span-4 relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-muted">
                        <x-icon name="search" size="16" />
                    </span>
                    <input
                        type="text"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Tìm theo số hiệu hoặc trích yếu"
                        aria-label="Tìm theo số hiệu hoặc trích yếu"
                        class="h-[42px] w-full rounded-lg border border-line-strong bg-surface text-ink text-sm !pl-10 pr-3 py-2"
                    />
                </div>

                <div class="md:col-span-2">
                    <select name="type" aria-label="Loại văn bản" class="h-[42px] w-full">
                        <option value="">Loại văn bản</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <select name="status" aria-label="Trạng thái" class="h-[42px] w-full">
                        <option value="">Trạng thái</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <select name="confidentiality" aria-label="Độ mật" class="h-[42px] w-full">
                        <option value="">Độ mật</option>
                        @foreach ($confidentialities as $level)
                            <option value="{{ $level->value }}" @selected(request('confidentiality') === $level->value)>{{ $level->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <select name="department_id" aria-label="Đơn vị trực thuộc" class="h-[42px] w-full">
                        <option value="">Tất cả đơn vị</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}" @selected((int) request('department_id') === $dept->id)>
                                {{ $dept->code }} — {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div>
                    @if (Auth::user()->isStaff())
                        <label class="inline-flex items-center gap-2 text-sm text-ink-secondary cursor-pointer select-none">
                            <input type="checkbox" name="assigned" value="me" @checked(request('assigned') === 'me') class="h-4 w-4 rounded border-line-strong">
                            <span>Chỉ hiển thị văn bản được giao cho tôi</span>
                        </label>
                    @endif
                </div>

                <div class="flex items-center gap-2 ms-auto">
                    @if ($hasActiveFilters)
                        <a
                            href="{{ route('documents.index') }}"
                            class="inline-flex items-center justify-center min-h-[40px] px-3.5 rounded-lg border border-hairline bg-surface hover:bg-hover text-sm font-medium text-ink-secondary hover:text-ink transition-colors duration-150 ease-archival"
                        >
                            Đặt lại
                        </a>
                    @endif
                    <x-primary-button class="min-w-[88px]">Lọc</x-primary-button>
                </div>
            </div>
        </form>

        {{-- Documents Registry Table --}}
        <div class="archival-card overflow-hidden">
            @if ($documents->isEmpty())
                <x-empty-state
                    icon="file-text"
                    title="Không tìm thấy văn bản phù hợp"
                    description="{{ $hasActiveFilters ? 'Hãy thử bỏ bớt điều kiện lọc hoặc tìm kiếm với từ khóa khác.' : 'Chưa có văn bản nào được lưu trong phạm vi truy cập của bạn.' }}"
                >
                    @if ($hasActiveFilters)
                        <a
                            href="{{ route('documents.index') }}"
                            class="inline-flex items-center gap-2 min-h-[40px] px-4 py-2 rounded-lg border border-hairline bg-surface hover:bg-hover text-sm font-medium text-ink transition-colors duration-150 ease-archival"
                        >
                            Xóa bộ lọc
                        </a>
                    @elseif (Auth::user()->can('create', App\Models\Document::class))
                        <a
                            href="{{ route('documents.create') }}"
                            class="inline-flex items-center gap-2 min-h-[40px] px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover text-accent-fg text-sm font-medium transition-colors duration-150 ease-archival"
                        >
                            <x-icon name="plus" size="16" />
                            <span>Tiếp nhận văn bản</span>
                        </a>
                    @endif
                </x-empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="archival-table">
                        <thead>
                            <tr>
                                <th>Số hiệu</th>
                                <th>Trích yếu</th>
                                <th>Đơn vị</th>
                                <th>Độ mật</th>
                                <th>Trạng thái</th>
                                <th>Ban hành / Hạn xử lý</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($documents as $doc)
                                @php
                                    $confDot = match ($doc->confidentiality?->value) {
                                        'secret' => 'bg-danger',
                                        'confidential' => 'bg-warning',
                                        default => 'bg-ink-muted',
                                    };
                                    $confTone = match ($doc->confidentiality?->value) {
                                        'secret' => 'danger',
                                        'confidential' => 'warning',
                                        default => 'neutral',
                                    };
                                    $statusTone = match ($doc->status?->value) {
                                        'pending_approval' => 'warning',
                                        'approved' => 'info',
                                        'rejected' => 'danger',
                                        'archived' => 'positive',
                                        default => 'neutral',
                                    };
                                    $isOverdue = $doc->deadline
                                        && $doc->deadline->isPast()
                                        && ! $doc->deadline->isToday()
                                        && $doc->status?->value !== 'archived';
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <a href="{{ route('documents.show', $doc) }}" class="inline-flex items-center gap-2 group">
                                            <span class="h-2 w-2 rounded-full {{ $confDot }}" title="Độ mật: {{ $doc->confidentiality?->label() }}"></span>
                                            <span class="font-mono text-[13px] font-medium text-ink group-hover:text-accent-text tabular">
                                                {{ $doc->document_number }}
                                            </span>
                                        </a>
                                    </td>
                                    <td class="max-w-md">
                                        <a href="{{ route('documents.show', $doc) }}" class="font-medium text-ink hover:text-accent-text hover:underline line-clamp-1">
                                            {{ $doc->title }}
                                        </a>
                                        <div class="mt-0.5 text-xs text-ink-muted">{{ $doc->type?->label() }}</div>
                                    </td>
                                    <td class="whitespace-nowrap font-mono text-xs text-ink-secondary">
                                        {{ $doc->department?->code ?? '-' }}
                                        @if ($doc->targetDepartment)
                                            → {{ $doc->targetDepartment->code }}
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <x-badge :tone="$confTone" dot>{{ $doc->confidentiality?->label() }}</x-badge>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <x-badge :tone="$statusTone">{{ $doc->status?->label() }}</x-badge>
                                    </td>
                                    <td class="whitespace-nowrap tabular">
                                        <div class="font-mono text-xs text-ink">{{ $doc->issued_date?->format('d/m/Y') }}</div>
                                        @if ($doc->deadline)
                                            <div class="mt-0.5 font-mono text-xs {{ $isOverdue ? 'text-danger font-medium' : 'text-ink-muted' }}">
                                                Hạn: {{ $doc->deadline->format('d/m/Y') }}
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($documents->hasPages())
                    <div class="px-4 py-3.5 border-t border-hairline">
                        {{ $documents->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
