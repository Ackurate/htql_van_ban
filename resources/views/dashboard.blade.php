<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-lg font-medium text-ink truncate">Bảng điều khiển</h1>
                <p class="text-xs text-ink-secondary truncate">
                    {{ $user->role?->label() }}
                    @if ($user->department)
                        · {{ $user->department->name }}
                    @else
                        · Toàn Trường (VLUTE)
                    @endif
                </p>
            </div>

            @if ($user->isClerk() && Route::has('documents.create'))
                <a
                    href="{{ route('documents.create') }}"
                    class="inline-flex items-center gap-2 min-h-[38px] px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover text-accent-fg text-sm font-medium transition-[background-color,transform] duration-150 ease-archival active:scale-[0.98]"
                >
                    <x-icon name="plus" size="16" />
                    <span>Tiếp nhận văn bản</span>
                </a>
            @elseif ($user->isLeader() && Route::has('approvals.index'))
                <a
                    href="{{ route('approvals.index') }}"
                    class="inline-flex items-center gap-2 min-h-[38px] px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover text-accent-fg text-sm font-medium transition-[background-color,transform] duration-150 ease-archival active:scale-[0.98]"
                >
                    <x-icon name="check-circle" size="16" />
                    <span>Hàng chờ phê duyệt</span>
                </a>
            @elseif ($user->isStaff() && Route::has('documents.index'))
                <a
                    href="{{ route('documents.index', ['assigned' => 'me']) }}"
                    class="inline-flex items-center gap-2 min-h-[38px] px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover text-accent-fg text-sm font-medium transition-[background-color,transform] duration-150 ease-archival active:scale-[0.98]"
                >
                    <x-icon name="inbox" size="16" />
                    <span>Việc được giao</span>
                </a>
            @elseif ($user->isAdmin() && Route::has('admin.users.create'))
                <a
                    href="{{ route('admin.users.create') }}"
                    class="inline-flex items-center gap-2 min-h-[38px] px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover text-accent-fg text-sm font-medium transition-[background-color,transform] duration-150 ease-archival active:scale-[0.98]"
                >
                    <x-icon name="plus" size="16" />
                    <span>Thêm tài khoản</span>
                </a>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <x-alert type="success">{{ session('status') }}</x-alert>
        @endif

        @if ($user->isAdmin())
            {{-- Admin KPI Row (numbers only, uniform height) --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="archival-card p-5 flex flex-col justify-between">
                    <div class="text-[13px] font-medium text-ink-secondary">Tổng tài khoản</div>
                    <div class="mt-3 text-3xl font-medium leading-none text-ink tabular">{{ number_format($stats['users_total']) }}</div>
                    <div class="mt-2 text-xs text-ink-muted">Đang quản lý trên hệ thống</div>
                </div>

                <div class="archival-card p-5 flex flex-col justify-between">
                    <div class="text-[13px] font-medium text-ink-secondary">Tài khoản đang khóa</div>
                    <div class="mt-3 text-3xl font-medium leading-none tabular {{ $stats['users_locked'] > 0 ? 'text-danger' : 'text-ink' }}">
                        {{ number_format($stats['users_locked']) }}
                    </div>
                    <div class="mt-2 text-xs text-ink-muted">Đã thu hồi phiên truy cập</div>
                </div>

                <div class="archival-card p-5 flex flex-col justify-between">
                    <div class="text-[13px] font-medium text-ink-secondary">Đơn vị trực thuộc</div>
                    <div class="mt-3 text-3xl font-medium leading-none text-ink tabular">{{ number_format($stats['departments_total']) }}</div>
                    <div class="mt-2 text-xs text-ink-muted">Khoa, Phòng, Trung tâm thuộc Trường</div>
                </div>

                <div class="archival-card p-5 flex flex-col justify-between">
                    <div class="text-[13px] font-medium text-ink-secondary">Từ chối quyền (403)</div>
                    <div class="mt-3 text-3xl font-medium leading-none tabular {{ $stats['access_denied_recent'] > 0 ? 'text-warning' : 'text-ink' }}">
                        {{ number_format($stats['access_denied_recent']) }}
                    </div>
                    <div class="mt-2 text-xs text-ink-muted tabular">Trong {{ number_format($stats['audit_logs_total']) }} bản ghi nhật ký</div>
                </div>
            </div>

            {{-- Admin Asymmetric Chart + Role Breakdown --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <section class="lg:col-span-8 archival-card p-6">
                    <div class="flex items-center justify-between gap-4 mb-5">
                        <div>
                            <h2 class="text-base font-medium text-ink">Phân bố sự kiện kiểm toán</h2>
                            <p class="mt-0.5 text-[13px] text-ink-secondary">Các loại tác vụ được ghi nhận nhiều nhất trong nhật ký bất biến</p>
                        </div>
                        <span class="font-mono text-xs text-ink-muted tabular">{{ number_format($stats['audit_logs_total']) }} bản ghi</span>
                    </div>

                    @if ($auditActionBreakdown->isEmpty())
                        <x-empty-state
                            icon="scroll-text"
                            title="Chưa có dữ liệu nhật ký"
                            description="Các sự kiện đăng nhập, điều hành và phân quyền sẽ hiển thị tại đây."
                        />
                    @else
                        @php
                            $maxAuditCount = max(1, (int) $auditActionBreakdown->max('count'));
                        @endphp
                        <div class="space-y-3.5">
                            @foreach ($auditActionBreakdown as $item)
                                @php
                                    $pct = max(4, (int) round(($item['count'] / $maxAuditCount) * 100));
                                    $isSecurityAlert = in_array($item['action'], ['ACCESS_DENIED', 'USER_LOCKED', 'LOGIN_FAILED', 'LOGIN_BLOCKED_INACTIVE', 'ACCOUNT_TEMP_LOCKED', 'FILE_INTEGRITY_FAILED'], true);
                                    $barClass = $isSecurityAlert ? 'bg-danger' : ($loop->first ? 'bg-accent' : 'bg-brand-slate');
                                @endphp
                                <div class="grid grid-cols-12 items-center gap-3">
                                    <div class="col-span-5 sm:col-span-4 truncate font-mono text-xs text-ink-secondary" title="{{ $item['action'] }}">
                                        {{ $item['action'] }}
                                    </div>
                                    <div class="col-span-5 sm:col-span-6">
                                        <div class="h-2.5 w-full rounded bg-raised overflow-hidden">
                                            <div class="h-full rounded {{ $barClass }}" style="width: {{ $pct }}%"></div>
                                        </div>
                                    </div>
                                    <div class="col-span-2 text-right font-mono text-xs font-medium text-ink tabular">
                                        {{ number_format($item['count']) }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="lg:col-span-4 archival-card p-6 flex flex-col justify-between">
                    <div>
                        <h2 class="text-base font-medium text-ink">Cơ cấu tài khoản theo vai trò</h2>
                        <p class="mt-0.5 text-[13px] text-ink-secondary">Số lượng tài khoản theo từng vai trò</p>

                        <dl class="mt-5 divide-y divide-hairline">
                            @foreach ($roleBreakdown as $roleRow)
                                <div class="py-2.5 flex items-center justify-between text-sm">
                                    <dt class="text-ink-secondary">{{ $roleRow['label'] }}</dt>
                                    <dd class="font-mono font-medium text-ink tabular">{{ number_format($roleRow['count']) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>

                    <div class="mt-5 pt-4 border-t border-hairline flex flex-wrap gap-2">
                        @if (Route::has('admin.users.index'))
                            <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-hairline bg-surface hover:bg-hover text-xs font-medium text-ink transition-colors duration-150 ease-archival">
                                <x-icon name="users" size="14" class="text-ink-muted" />
                                <span>Tài khoản</span>
                            </a>
                        @endif
                        @if (Route::has('admin.departments.index'))
                            <a href="{{ route('admin.departments.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-hairline bg-surface hover:bg-hover text-xs font-medium text-ink transition-colors duration-150 ease-archival">
                                <x-icon name="building-2" size="14" class="text-ink-muted" />
                                <span>Đơn vị</span>
                            </a>
                        @endif
                        @if (Route::has('admin.audit-logs.index'))
                            <a href="{{ route('admin.audit-logs.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-hairline bg-surface hover:bg-hover text-xs font-medium text-ink transition-colors duration-150 ease-archival">
                                <x-icon name="scroll-text" size="14" class="text-ink-muted" />
                                <span>Nhật ký</span>
                            </a>
                        @endif
                    </div>
                </section>
            </div>

            {{-- Admin Recent Audit Logs --}}
            <section class="archival-card overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-medium text-ink">Nhật ký hoạt động gần nhất</h2>
                        <p class="text-xs text-ink-muted">Lưu vết truy cập và thay đổi hệ thống theo thời gian thực</p>
                    </div>
                    @if (Route::has('admin.audit-logs.index'))
                        <a href="{{ route('admin.audit-logs.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-accent-text hover:underline">
                            <span>Xem toàn bộ</span>
                            <x-icon name="chevron-right" size="15" />
                        </a>
                    @endif
                </div>

                @if ($recentAuditLogs->isEmpty())
                    <x-empty-state icon="scroll-text" title="Chưa có bản ghi nhật ký" />
                @else
                    <div class="overflow-x-auto">
                        <table class="archival-table">
                            <thead>
                                <tr>
                                    <th>Thời gian</th>
                                    <th>Sự kiện</th>
                                    <th>Tác nhân</th>
                                    <th>Vai trò</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentAuditLogs as $log)
                                    @php
                                        $actionTone = match (true) {
                                            in_array($log->action, ['ACCESS_DENIED', 'USER_LOCKED', 'LOGIN_FAILED', 'LOGIN_BLOCKED_INACTIVE', 'ACCOUNT_TEMP_LOCKED', 'FILE_INTEGRITY_FAILED'], true) => 'danger',
                                            in_array($log->action, ['APPROVE_DOC', 'LOGIN_SUCCESS', 'USER_UNLOCKED'], true) => 'positive',
                                            $log->action === 'REJECT_DOC' => 'warning',
                                            default => 'neutral',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="whitespace-nowrap font-mono text-xs text-ink-secondary tabular">
                                            {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                        </td>
                                        <td>
                                            <x-badge :tone="$actionTone" mono>{{ $log->action }}</x-badge>
                                        </td>
                                        <td class="text-ink">{{ $log->user?->email ?? 'Khách / Hệ thống' }}</td>
                                        <td class="text-ink-secondary">{{ \App\Enums\UserRole::tryFrom((string) $log->actor_role)?->label() ?? $log->actor_role ?? '-' }}</td>
                                        <td class="font-mono text-xs text-ink-muted tabular">{{ $log->ip_address }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @else
            {{-- Non-Admin KPI Row --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="archival-card p-5 flex flex-col justify-between">
                    <div class="text-[13px] font-medium text-ink-secondary">Văn bản trong phạm vi</div>
                    <div class="mt-3 text-3xl font-medium leading-none text-ink tabular">{{ number_format($stats['visible_total']) }}</div>
                    <div class="mt-2 text-xs text-ink-muted">Theo phân quyền hiện tại</div>
                </div>

                <div class="archival-card p-5 flex flex-col justify-between">
                    <div class="text-[13px] font-medium text-ink-secondary">Đang chờ duyệt</div>
                    <div class="mt-3 text-3xl font-medium leading-none tabular {{ $stats['pending_approval'] > 0 ? 'text-warning' : 'text-ink' }}">
                        {{ number_format($stats['pending_approval']) }}
                    </div>
                    <div class="mt-2 text-xs text-ink-muted">Chờ lãnh đạo xem xét</div>
                </div>

                <div class="archival-card p-5 flex flex-col justify-between">
                    <div class="text-[13px] font-medium text-ink-secondary">Đang xử lý</div>
                    <div class="mt-3 text-3xl font-medium leading-none text-info tabular">{{ number_format($stats['approved']) }}</div>
                    <div class="mt-2 text-xs text-ink-muted">Đã phê duyệt và phân công</div>
                </div>

                <div class="archival-card p-5 flex flex-col justify-between">
                    <div class="text-[13px] font-medium text-ink-secondary">
                        @if ($user->isStaff())
                            Việc chưa hoàn thành
                        @elseif ($user->isClerk())
                            Nháp / Cần chỉnh sửa
                        @else
                            Đã hoàn thành
                        @endif
                    </div>
                    <div class="mt-3 text-3xl font-medium leading-none text-ink tabular">
                        @if ($user->isStaff())
                            {{ number_format($stats['my_pending_assignments'] ?? 0) }}
                        @elseif ($user->isClerk())
                            {{ number_format($stats['draft_or_rejected'] ?? 0) }}
                        @else
                            {{ number_format($stats['archived']) }}
                        @endif
                    </div>
                    <div class="mt-2 text-xs text-ink-muted">
                        @if ($user->isStaff())
                            Phân công trực tiếp cho bạn
                        @elseif ($user->isClerk())
                            Bản nháp hoặc bị trả về
                        @else
                            Hồ sơ đã đóng và lưu trữ
                        @endif
                    </div>
                </div>
            </div>

            {{-- Non-Admin Moment #1: Asymmetric Distribution Chart + Quick Scope Panel --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <section class="lg:col-span-8 archival-card p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
                            <div>
                                <h2 class="text-base font-medium text-ink">Phân bố trạng thái văn bản</h2>
                                <p class="mt-0.5 text-[13px] text-ink-secondary">Tỷ trọng hồ sơ theo từng giai đoạn xử lý trong phạm vi truy cập</p>
                            </div>
                            <span class="font-mono text-xs text-ink-muted tabular">{{ number_format($stats['visible_total']) }} hồ sơ</span>
                        </div>

                        @php
                            $maxStatusCount = max(1, (int) $statusBreakdown->max('count'));
                            $focusStatusKey = $user->isLeader()
                                ? 'pending_approval'
                                : ($user->isStaff() ? 'approved' : 'draft');
                        @endphp

                        <div class="space-y-3.5">
                            @foreach ($statusBreakdown as $row)
                                @php
                                    $pct = $stats['visible_total'] > 0
                                        ? (int) round(($row['count'] / $maxStatusCount) * 100)
                                        : 0;
                                    $barWidth = $row['count'] > 0 ? max(4, $pct) : 0;
                                    $isFocus = $row['key'] === $focusStatusKey;
                                    $barColor = match ($row['key']) {
                                        'pending_approval' => 'bg-warning',
                                        'approved' => 'bg-info',
                                        'rejected' => 'bg-danger',
                                        'archived' => 'bg-positive',
                                        default => $isFocus ? 'bg-accent' : 'bg-brand-slate',
                                    };
                                @endphp
                                <div class="grid grid-cols-12 items-center gap-3">
                                    <div class="col-span-4 sm:col-span-3 flex items-center gap-2 text-[13px] {{ $isFocus ? 'font-medium text-ink' : 'text-ink-secondary' }}">
                                        <span>{{ $row['label'] }}</span>
                                    </div>
                                    <div class="col-span-6 sm:col-span-7">
                                        <div class="h-2.5 w-full rounded bg-raised overflow-hidden">
                                            @if ($barWidth > 0)
                                                <div class="h-full rounded {{ $barColor }}" style="width: {{ $barWidth }}%"></div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-span-2 text-right font-mono text-xs font-medium text-ink tabular">
                                        {{ number_format($row['count']) }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-6 pt-5 border-t border-hairline grid grid-cols-3 gap-4">
                        @foreach ($typeBreakdown as $typeRow)
                            <div>
                                <div class="text-xs text-ink-muted">{{ $typeRow['label'] }}</div>
                                <div class="mt-1 text-lg font-medium text-ink tabular">{{ number_format($typeRow['count']) }}</div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="lg:col-span-4 archival-card p-6 flex flex-col justify-between">
                    <div>
                        <h2 class="text-base font-medium text-ink">Theo dõi nhanh</h2>
                        <p class="mt-0.5 text-[13px] text-ink-secondary">Truy cập nhanh theo trạng thái xử lý</p>

                        @if ($overdueCount > 0)
                            <div class="mt-4 rounded-xl border border-hairline bg-warning-soft p-3.5 flex items-start gap-2.5">
                                <x-icon name="clock" size="16" class="mt-0.5 text-warning" />
                                <div class="text-[13px] text-ink">
                                    Có <span class="font-medium tabular">{{ $overdueCount }}</span> văn bản đã quá hạn xử lý nhưng chưa hoàn thành.
                                </div>
                            </div>
                        @endif

                        <div class="mt-4 divide-y divide-hairline">
                            @foreach ($statusBreakdown as $row)
                                @if (Route::has('documents.index'))
                                    <a
                                        href="{{ route('documents.index', ['status' => $row['key']]) }}"
                                        class="py-2.5 flex items-center justify-between text-sm text-ink-secondary hover:text-ink transition-colors duration-150 ease-archival"
                                    >
                                        <span>{{ $row['label'] }}</span>
                                        <span class="inline-flex items-center gap-1.5 font-mono text-xs text-ink-muted tabular">
                                            <span>{{ number_format($row['count']) }}</span>
                                            <x-icon name="chevron-right" size="14" />
                                        </span>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    @if (Route::has('documents.index'))
                        <div class="mt-5 pt-4 border-t border-hairline">
                            <a href="{{ route('documents.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-accent-text hover:underline">
                                <span>Mở sổ đăng ký văn bản</span>
                                <x-icon name="arrow-right" size="15" />
                            </a>
                        </div>
                    @endif
                </section>
            </div>

            {{-- Recent Documents Ledger --}}
            <section class="archival-card overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-medium text-ink">Văn bản cập nhật gần đây</h2>
                        <p class="text-xs text-ink-muted">Tối đa 8 văn bản mới nhất trong phạm vi quyền hạn</p>
                    </div>
                    @if (Route::has('documents.index'))
                        <a href="{{ route('documents.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-accent-text hover:underline">
                            <span>Xem tất cả</span>
                            <x-icon name="chevron-right" size="15" />
                        </a>
                    @endif
                </div>

                @if ($recentDocuments->isEmpty())
                    <x-empty-state
                        icon="file-text"
                        title="Chưa có văn bản nào trong phạm vi hiển thị"
                        description="Khi văn bản được tiếp nhận hoặc phân công, danh sách sẽ hiển thị tại đây."
                    >
                        @if ($user->isClerk() && Route::has('documents.create'))
                            <a
                                href="{{ route('documents.create') }}"
                                class="inline-flex items-center gap-2 min-h-[40px] px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover text-accent-fg text-sm font-medium transition-[background-color,transform] duration-150 ease-archival"
                            >
                                <x-icon name="plus" size="16" />
                                <span>Tiếp nhận văn bản đầu tiên</span>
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
                                    <th>Ban hành</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentDocuments as $doc)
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
                                    @endphp
                                    <tr>
                                        <td class="whitespace-nowrap">
                                            <div class="inline-flex items-center gap-2">
                                                <span class="h-2 w-2 rounded-full {{ $confDot }}" title="Độ mật: {{ $doc->confidentiality?->label() }}"></span>
                                                <span class="font-mono text-[13px] font-medium text-ink tabular">{{ $doc->document_number }}</span>
                                            </div>
                                        </td>
                                        <td class="max-w-md">
                                            @if (Route::has('documents.show'))
                                                <a href="{{ route('documents.show', $doc) }}" class="font-medium text-ink hover:text-accent-text hover:underline line-clamp-1">
                                                    {{ $doc->title }}
                                                </a>
                                            @else
                                                <span class="font-medium text-ink">{{ $doc->title }}</span>
                                            @endif
                                            <div class="text-xs text-ink-muted">{{ $doc->type?->label() }}</div>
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
                                        <td class="whitespace-nowrap font-mono text-xs text-ink-muted tabular">
                                            {{ $doc->issued_date?->format('d/m/Y') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-app-layout>
