<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-lg font-medium text-ink truncate">Quản lý Tài khoản Người dùng</h1>
                <p class="text-xs text-ink-secondary tabular">{{ number_format($users->total()) }} tài khoản cán bộ, giảng viên trong hệ thống</p>
            </div>

            <a
                href="{{ route('admin.users.create') }}"
                class="inline-flex items-center gap-2 min-h-[38px] px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover text-accent-fg text-sm font-medium transition-[background-color,transform] duration-150 ease-archival active:scale-[0.98]"
            >
                <x-icon name="plus" size="16" />
                <span>Thêm tài khoản</span>
            </a>
        </div>
    </x-slot>

    <div
        class="space-y-6"
        x-data="{
            lockTarget: null,
            lockReason: '',
            openLockModal(userData) {
                this.lockTarget = userData;
                this.lockReason = '';
                this.$dispatch('open-modal', 'lock-user-modal');
            }
        }"
    >
        @if (session('status'))
            <x-alert type="success">{{ session('status') }}</x-alert>
        @endif

        @if ($errors->has('lock') || $errors->has('locked_reason'))
            <x-alert type="error">
                @foreach ($errors->get('lock') as $msg)
                    <div>{{ $msg }}</div>
                @endforeach
                @foreach ($errors->get('locked_reason') as $msg)
                    <div>{{ $msg }}</div>
                @endforeach
            </x-alert>
        @endif

        <div class="archival-card overflow-hidden">
            @if ($users->isEmpty())
                <x-empty-state icon="users" title="Chưa có tài khoản người dùng" />
            @else
                <div class="overflow-x-auto">
                    <table class="archival-table">
                        <thead>
                            <tr>
                                <th>Họ và tên</th>
                                <th>Vai trò</th>
                                <th>Đơn vị trực thuộc</th>
                                <th>Trạng thái</th>
                                <th class="text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $u)
                                @php
                                    $roleTone = match ($u->role?->value) {
                                        'admin' => 'accent',
                                        'leader' => 'warning',
                                        default => 'neutral',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <div class="font-medium text-ink">{{ $u->name }}</div>
                                        <div class="text-xs text-ink-secondary">{{ $u->email }}</div>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <x-badge :tone="$roleTone">{{ $u->role?->label() }}</x-badge>
                                    </td>
                                    <td class="text-ink-secondary">
                                        @if ($u->department)
                                            <span>{{ $u->department->name }}</span>
                                            <span class="font-mono text-xs text-ink-muted ml-1">({{ $u->department->code }})</span>
                                        @else
                                            <span class="text-ink-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($u->isActive())
                                            <x-badge tone="positive" dot>Hoạt động</x-badge>
                                        @else
                                            <div class="space-y-1">
                                                <x-badge tone="danger" dot>Đã khóa</x-badge>
                                                @if ($u->locked_reason)
                                                    <div class="text-xs text-ink-secondary max-w-xs">{{ $u->locked_reason }}</div>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <a
                                                href="{{ route('admin.users.edit', $u) }}"
                                                class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border border-hairline bg-surface hover:bg-hover text-xs font-medium text-ink transition-colors duration-150 ease-archival"
                                            >
                                                <x-icon name="pencil" size="13" class="text-ink-muted" />
                                                <span>Sửa</span>
                                            </a>

                                            @if ($u->isActive() && ! Auth::user()->is($u))
                                                <button
                                                    type="button"
                                                    x-on:click="openLockModal(@js([
                                                        'name' => $u->name,
                                                        'email' => $u->email,
                                                        'action' => route('admin.users.lock', $u),
                                                    ]))"
                                                    class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border border-hairline bg-danger-soft hover:bg-danger hover:text-white text-xs font-medium text-danger transition-colors duration-150 ease-archival"
                                                >
                                                    <x-icon name="lock" size="13" />
                                                    <span>Khóa</span>
                                                </button>
                                            @elseif (! $u->isActive())
                                                <form method="POST" action="{{ route('admin.users.unlock', $u) }}" class="inline">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border border-hairline bg-positive-soft hover:bg-positive hover:text-white text-xs font-medium text-positive transition-colors duration-150 ease-archival"
                                                    >
                                                        <x-icon name="unlock" size="13" />
                                                        <span>Mở khóa</span>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($users->hasPages())
                    <div class="px-4 py-3.5 border-t border-hairline">
                        {{ $users->links() }}
                    </div>
                @endif
            @endif
        </div>

        {{-- Lock User Modal --}}
        <x-modal name="lock-user-modal" maxWidth="md" focusable>
            <form method="POST" :action="lockTarget ? lockTarget.action : '#'" class="p-6 space-y-4">
                @csrf
                <div class="flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-danger-soft text-danger">
                        <x-icon name="lock" size="18" />
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-base font-medium text-ink">Khóa tài khoản người dùng</h3>
                        <p class="mt-1 text-sm text-ink-secondary">
                            Khóa tài khoản <span class="font-medium text-ink" x-text="lockTarget?.name"></span> (<span class="font-mono text-xs" x-text="lockTarget?.email"></span>) sẽ ngắt và thu hồi toàn bộ phiên đăng nhập hiện tại ngay lập tức.
                        </p>
                    </div>
                </div>

                <div>
                    <x-input-label for="modal_locked_reason" value="Lý do khóa tài khoản (bắt buộc)" />
                    <x-text-input
                        id="modal_locked_reason"
                        name="locked_reason"
                        type="text"
                        x-model="lockReason"
                        class="w-full"
                        placeholder="VD: Chuyển công tác / Vi phạm quy chế bảo mật"
                        required
                    />
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-secondary-button x-on:click="$dispatch('close')">Hủy</x-secondary-button>
                    <x-danger-button>Xác nhận khóa tài khoản</x-danger-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-app-layout>
