<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-lg font-medium text-ink truncate">Nhật ký Kiểm toán</h1>
                <p class="text-xs text-ink-secondary tabular">
                    {{ number_format($auditLogs->total()) }} bản ghi lưu vết thao tác hệ thống
                </p>
            </div>

            <x-badge tone="accent">
                <x-icon name="shield-check" size="14" />
                <span>Bất biến · Chỉ đọc</span>
            </x-badge>
        </div>
    </x-slot>

    @php
        $hasLogFilters = request()->filled('action')
            || request()->filled('user_id')
            || request()->filled('actor_role')
            || request()->filled('from_date')
            || request()->filled('to_date');
    @endphp

    <div class="space-y-6">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="archival-card p-4 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-3">
                    <x-input-label for="filter_action" value="Sự kiện" />
                    <select id="filter_action" name="action" class="h-[42px] w-full font-mono text-xs">
                        <option value="">Tất cả</option>
                        @foreach ($actions as $action)
                            <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3">
                    <x-input-label for="filter_user" value="Tác nhân" />
                    <select id="filter_user" name="user_id" class="h-[42px] w-full">
                        <option value="">Tất cả</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected((int) request('user_id') === $u->id)>{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <x-input-label for="filter_role" value="Vai trò" />
                    <select id="filter_role" name="actor_role" class="h-[42px] w-full">
                        <option value="">Tất cả</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(request('actor_role') === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <x-input-label for="from_date" value="Từ ngày" />
                    <x-text-input id="from_date" type="date" name="from_date" :value="request('from_date')" class="h-[42px] w-full tabular" />
                </div>

                <div class="md:col-span-2">
                    <x-input-label for="to_date" value="Đến ngày" />
                    <x-text-input id="to_date" type="date" name="to_date" :value="request('to_date')" class="h-[42px] w-full tabular" />
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                @if ($hasLogFilters)
                    <a
                        href="{{ route('admin.audit-logs.index') }}"
                        class="inline-flex items-center justify-center min-h-[40px] px-3.5 rounded-lg border border-hairline bg-surface hover:bg-hover text-sm font-medium text-ink-secondary hover:text-ink transition-colors duration-150 ease-archival"
                    >
                        Đặt lại
                    </a>
                @endif
                <x-primary-button class="min-w-[120px]">Lọc nhật ký</x-primary-button>
            </div>
        </form>

        <div class="archival-card overflow-hidden">
            @if ($auditLogs->isEmpty())
                <x-empty-state icon="scroll-text" title="Không có bản ghi nhật ký phù hợp" />
            @else
                <div class="overflow-x-auto">
                    <table class="archival-table">
                        <thead>
                            <tr>
                                <th>Thời gian</th>
                                <th>Sự kiện</th>
                                <th>Tác nhân</th>
                                <th>Đối tượng</th>
                                <th>Chi tiết thay đổi</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($auditLogs as $log)
                                @php
                                    $actionTone = match (true) {
                                        in_array($log->action, ['ACCESS_DENIED', 'USER_LOCKED', 'LOGIN_FAILED', 'LOGIN_BLOCKED_INACTIVE', 'ACCOUNT_TEMP_LOCKED', 'FILE_INTEGRITY_FAILED'], true) => 'danger',
                                        in_array($log->action, ['APPROVE_DOC', 'LOGIN_SUCCESS', 'USER_UNLOCKED'], true) => 'positive',
                                        $log->action === 'REJECT_DOC' => 'warning',
                                        default => 'neutral',
                                    };
                                @endphp
                                <tr class="align-top">
                                    <td class="whitespace-nowrap font-mono text-xs text-ink-secondary tabular">
                                        {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <x-badge :tone="$actionTone" mono>{{ $log->action }}</x-badge>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <div class="text-sm text-ink">{{ $log->user?->email ?? 'Khách / Hệ thống' }}</div>
                                        <div class="text-xs text-ink-muted">{{ \App\Enums\UserRole::tryFrom((string) $log->actor_role)?->label() ?? $log->actor_role ?? '-' }}</div>
                                    </td>
                                    <td class="whitespace-nowrap font-mono text-xs text-ink-secondary">
                                        @if ($log->target_type)
                                            {{ class_basename($log->target_type) }}#{{ $log->target_id }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="max-w-md font-mono text-xs text-ink-secondary break-words space-y-1">
                                        @if ($log->old_values)
                                            <div>
                                                <span class="text-ink-muted">Cũ:</span>
                                                <span class="text-ink">{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }}</span>
                                            </div>
                                        @endif
                                        @if ($log->new_values)
                                            <div>
                                                <span class="text-ink-muted">Mới:</span>
                                                <span class="text-ink">{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</span>
                                            </div>
                                        @endif
                                        @if (! $log->old_values && ! $log->new_values)
                                            <span class="text-ink-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap font-mono text-xs text-ink-muted tabular">{{ $log->ip_address }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($auditLogs->hasPages())
                    <div class="px-4 py-3.5 border-t border-hairline">
                        {{ $auditLogs->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
