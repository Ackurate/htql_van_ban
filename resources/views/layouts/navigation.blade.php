@php
    $currentUser = Auth::user();
    $hideBrandHeader = $hideBrandHeader ?? false;
    $isAssignedFilter = request()->routeIs('documents.index') && request('assigned') === 'me';
    $isDocumentsList = request()->routeIs('documents.index', 'documents.show', 'documents.edit') && ! $isAssignedFilter;
@endphp

@if (! $hideBrandHeader)
    <div class="flex h-[68px] shrink-0 items-center px-4 border-b border-hairline">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-ink min-w-0 focus-visible:outline-none">
            <x-application-logo class="h-8 w-8 shrink-0" />
            <div class="min-w-0">
                <span class="block text-[14px] font-semibold tracking-tight text-ink leading-tight truncate">VLUTE · Quản lý Văn bản</span>
                <span class="block text-[11px] text-ink-muted leading-tight truncate">ĐH Công nghệ Kỹ thuật Vĩnh Long</span>
            </div>
        </a>
    </div>
@endif

<nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
    <div>
        <div class="px-2.5 mb-2 text-xs font-medium text-ink-muted">Tổng quan</div>
        <div class="space-y-1">
            <a
                href="{{ route('dashboard') }}"
                @if (request()->routeIs('dashboard')) aria-current="page" @endif
                class="flex h-11 lg:h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm transition-colors duration-150 ease-archival {{ request()->routeIs('dashboard') ? 'bg-accent-soft text-accent-text border border-accent-border font-semibold' : 'text-ink-secondary hover:bg-hover hover:text-ink border border-transparent font-medium' }}"
            >
                <x-icon name="layout-dashboard" size="17" class="{{ request()->routeIs('dashboard') ? 'text-accent-text' : 'text-ink-muted' }}" />
                <span class="truncate">Bảng điều khiển</span>
            </a>
        </div>
    </div>

    @if (! $currentUser->isAdmin())
        <div>
            <div class="px-2.5 mb-2 text-xs font-medium text-ink-muted">Điều hành văn bản</div>
            <div class="space-y-1">
                @if (Route::has('documents.index'))
                    <a
                        href="{{ route('documents.index') }}"
                        @if ($isDocumentsList) aria-current="page" @endif
                        class="flex h-11 lg:h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm transition-colors duration-150 ease-archival {{ $isDocumentsList ? 'bg-accent-soft text-accent-text border border-accent-border font-semibold' : 'text-ink-secondary hover:bg-hover hover:text-ink border border-transparent font-medium' }}"
                    >
                        <x-icon name="file-text" size="17" class="{{ $isDocumentsList ? 'text-accent-text' : 'text-ink-muted' }}" />
                        <span class="truncate">Danh sách văn bản</span>
                    </a>
                @endif

                @can('create', \App\Models\Document::class)
                    <a
                        href="{{ route('documents.create') }}"
                        @if (request()->routeIs('documents.create')) aria-current="page" @endif
                        class="flex h-11 lg:h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm transition-colors duration-150 ease-archival {{ request()->routeIs('documents.create') ? 'bg-accent-soft text-accent-text border border-accent-border font-semibold' : 'text-ink-secondary hover:bg-hover hover:text-ink border border-transparent font-medium' }}"
                    >
                        <x-icon name="file-plus" size="17" class="{{ request()->routeIs('documents.create') ? 'text-accent-text' : 'text-ink-muted' }}" />
                        <span class="truncate">Tiếp nhận văn bản</span>
                    </a>
                @endcan

                @if ($currentUser->isLeader() && Route::has('approvals.index'))
                    <a
                        href="{{ route('approvals.index') }}"
                        @if (request()->routeIs('approvals.*')) aria-current="page" @endif
                        class="flex h-11 lg:h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm transition-colors duration-150 ease-archival {{ request()->routeIs('approvals.*') ? 'bg-accent-soft text-accent-text border border-accent-border font-semibold' : 'text-ink-secondary hover:bg-hover hover:text-ink border border-transparent font-medium' }}"
                    >
                        <x-icon name="check-circle" size="17" class="{{ request()->routeIs('approvals.*') ? 'text-accent-text' : 'text-ink-muted' }}" />
                        <span class="truncate">Hàng chờ phê duyệt</span>
                    </a>
                @endif

                @if ($currentUser->isStaff() && Route::has('documents.index'))
                    <a
                        href="{{ route('documents.index', ['assigned' => 'me']) }}"
                        @if ($isAssignedFilter) aria-current="page" @endif
                        class="flex h-11 lg:h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm transition-colors duration-150 ease-archival {{ $isAssignedFilter ? 'bg-accent-soft text-accent-text border border-accent-border font-semibold' : 'text-ink-secondary hover:bg-hover hover:text-ink border border-transparent font-medium' }}"
                    >
                        <x-icon name="inbox" size="17" class="{{ $isAssignedFilter ? 'text-accent-text' : 'text-ink-muted' }}" />
                        <span class="truncate">Việc được giao</span>
                    </a>
                @endif
            </div>
        </div>
    @endif

    @if ($currentUser->isAdmin())
        <div>
            <div class="px-2.5 mb-2 text-xs font-medium text-ink-muted">Quản trị hệ thống</div>
            <div class="space-y-1">
                @if (Route::has('admin.users.index'))
                    <a
                        href="{{ route('admin.users.index') }}"
                        @if (request()->routeIs('admin.users.*')) aria-current="page" @endif
                        class="flex h-11 lg:h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm transition-colors duration-150 ease-archival {{ request()->routeIs('admin.users.*') ? 'bg-accent-soft text-accent-text border border-accent-border font-semibold' : 'text-ink-secondary hover:bg-hover hover:text-ink border border-transparent font-medium' }}"
                    >
                        <x-icon name="users" size="17" class="{{ request()->routeIs('admin.users.*') ? 'text-accent-text' : 'text-ink-muted' }}" />
                        <span class="truncate">Tài khoản người dùng</span>
                    </a>
                @endif

                @if (Route::has('admin.departments.index'))
                    <a
                        href="{{ route('admin.departments.index') }}"
                        @if (request()->routeIs('admin.departments.*')) aria-current="page" @endif
                        class="flex h-11 lg:h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm transition-colors duration-150 ease-archival {{ request()->routeIs('admin.departments.*') ? 'bg-accent-soft text-accent-text border border-accent-border font-semibold' : 'text-ink-secondary hover:bg-hover hover:text-ink border border-transparent font-medium' }}"
                    >
                        <x-icon name="building-2" size="17" class="{{ request()->routeIs('admin.departments.*') ? 'text-accent-text' : 'text-ink-muted' }}" />
                        <span class="truncate">Đơn vị trực thuộc</span>
                    </a>
                @endif

                @if (Route::has('admin.audit-logs.index'))
                    <a
                        href="{{ route('admin.audit-logs.index') }}"
                        @if (request()->routeIs('admin.audit-logs.*')) aria-current="page" @endif
                        class="flex h-11 lg:h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm transition-colors duration-150 ease-archival {{ request()->routeIs('admin.audit-logs.*') ? 'bg-accent-soft text-accent-text border border-accent-border font-semibold' : 'text-ink-secondary hover:bg-hover hover:text-ink border border-transparent font-medium' }}"
                    >
                        <x-icon name="scroll-text" size="17" class="{{ request()->routeIs('admin.audit-logs.*') ? 'text-accent-text' : 'text-ink-muted' }}" />
                        <span class="truncate">Nhật ký kiểm toán</span>
                    </a>
                @endif
            </div>
        </div>
    @endif
</nav>

<div class="shrink-0 border-t border-hairline p-3">
    <div class="rounded-xl border border-hairline bg-surface p-3">
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="truncate text-sm font-medium text-ink">{{ $currentUser->name }}</p>
                <p class="mt-0.5 truncate text-xs text-ink-secondary">
                    {{ $currentUser->role?->label() }}
                    @if ($currentUser->department)
                        · <span class="font-mono">{{ $currentUser->department->code }}</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="mt-3 flex items-center gap-1.5 pt-2.5 border-t border-hairline">
            <a
                href="{{ route('profile.edit') }}"
                class="shrink-0 inline-flex items-center justify-center gap-1.5 h-11 lg:h-8 px-3 lg:px-2.5 rounded-lg text-xs font-medium whitespace-nowrap transition-colors duration-150 ease-archival {{ request()->routeIs('profile.*') ? 'bg-raised text-ink' : 'text-ink-secondary hover:bg-hover hover:text-ink' }}"
            >
                <x-icon name="user" size="14" class="text-ink-muted" />
                <span>Hồ sơ</span>
            </a>

            <form method="POST" action="{{ route('logout') }}" class="flex-1 min-w-0">
                @csrf
                <button
                    type="submit"
                    class="w-full inline-flex items-center justify-center gap-1.5 h-11 lg:h-8 px-3 lg:px-2.5 rounded-lg text-xs font-medium whitespace-nowrap text-ink-secondary hover:bg-danger-soft hover:text-danger transition-colors duration-150 ease-archival"
                >
                    <x-icon name="log-out" size="14" />
                    <span>Đăng xuất</span>
                </button>
            </form>
        </div>
    </div>
</div>
