<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Bảng điều khiển — {{ $user->role?->label() }}
            </h2>
            @if ($user->isClerk() && Route::has('documents.create'))
                <a href="{{ route('documents.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                    + Tiếp nhận / Tạo văn bản
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($user->isAdmin())
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                        <div class="text-sm text-gray-500">Tổng tài khoản</div>
                        <div class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['users_total'] }}</div>
                    </div>
                    <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                        <div class="text-sm text-gray-500">Tài khoản đang khóa</div>
                        <div class="text-2xl font-bold text-red-600 mt-1">{{ $stats['users_locked'] }}</div>
                    </div>
                    <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                        <div class="text-sm text-gray-500">Phòng ban</div>
                        <div class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['departments_total'] }}</div>
                    </div>
                    <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                        <div class="text-sm text-gray-500">Từ chối quyền (403)</div>
                        <div class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['access_denied_recent'] }}</div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Nhật ký hoạt động gần nhất</h3>
                        @if (Route::has('admin.audit-logs.index'))
                            <a href="{{ route('admin.audit-logs.index') }}" class="text-sm text-indigo-600 hover:underline">Xem toàn bộ</a>
                        @endif
                    </div>
                    @if ($recentAuditLogs->isEmpty())
                        <p class="text-sm text-gray-500">Chưa có bản ghi nhật ký.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50 text-gray-600">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Thời gian</th>
                                        <th class="px-3 py-2 text-left">Sự kiện</th>
                                        <th class="px-3 py-2 text-left">Tác nhân</th>
                                        <th class="px-3 py-2 text-left">IP</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($recentAuditLogs as $log)
                                        <tr>
                                            <td class="px-3 py-2 text-gray-600">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                                            <td class="px-3 py-2 font-mono text-xs font-semibold">{{ $log->action }}</td>
                                            <td class="px-3 py-2">{{ $log->user?->email ?? 'Khách / Hệ thống' }}</td>
                                            <td class="px-3 py-2 text-gray-500">{{ $log->ip_address }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                        <div class="text-sm text-gray-500">Văn bản trong phạm vi</div>
                        <div class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['visible_total'] }}</div>
                    </div>
                    <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                        <div class="text-sm text-gray-500">Chờ duyệt</div>
                        <div class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['pending_approval'] }}</div>
                    </div>
                    <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                        <div class="text-sm text-gray-500">Đang xử lý</div>
                        <div class="text-2xl font-bold text-indigo-600 mt-1">{{ $stats['approved'] }}</div>
                    </div>
                    <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                        @if (isset($stats['my_pending_assignments']))
                            <div class="text-sm text-gray-500">Việc được giao chưa xong</div>
                            <div class="text-2xl font-bold text-rose-600 mt-1">{{ $stats['my_pending_assignments'] }}</div>
                        @elseif (isset($stats['draft_or_rejected']))
                            <div class="text-sm text-gray-500">Bản nháp / Bị trả về</div>
                            <div class="text-2xl font-bold text-slate-700 mt-1">{{ $stats['draft_or_rejected'] }}</div>
                        @else
                            <div class="text-sm text-gray-500">Hoàn thành</div>
                            <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['archived'] }}</div>
                        @endif
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Văn bản gần đây</h3>
                        @if (Route::has('documents.index'))
                            <a href="{{ route('documents.index') }}" class="text-sm text-indigo-600 hover:underline">Danh sách đầy đủ</a>
                        @endif
                    </div>

                    @if ($recentDocuments->isEmpty())
                        <p class="text-sm text-gray-500">Chưa có văn bản nào trong phạm vi truy cập của bạn.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50 text-gray-600">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Số hiệu</th>
                                        <th class="px-3 py-2 text-left">Trích yếu</th>
                                        <th class="px-3 py-2 text-left">Độ mật</th>
                                        <th class="px-3 py-2 text-left">Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($recentDocuments as $doc)
                                        <tr>
                                            <td class="px-3 py-2 font-medium">{{ $doc->document_number }}</td>
                                            <td class="px-3 py-2">
                                                @if (Route::has('documents.show'))
                                                    <a href="{{ route('documents.show', $doc) }}" class="text-indigo-600 hover:underline">{{ $doc->title }}</a>
                                                @else
                                                    {{ $doc->title }}
                                                @endif
                                            </td>
                                            <td class="px-3 py-2">{{ $doc->confidentiality?->label() }}</td>
                                            <td class="px-3 py-2">{{ $doc->status?->label() }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
