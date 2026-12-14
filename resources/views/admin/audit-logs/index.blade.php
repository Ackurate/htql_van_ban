<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Nhật ký Kiểm toán (Audit Log — Bất biến)
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="bg-white p-4 rounded-lg shadow-sm grid grid-cols-1 md:grid-cols-6 gap-3">
                <select name="action" class="rounded-md border-gray-300 text-sm">
                    <option value="">-- Tất cả sự kiện --</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                    @endforeach
                </select>

                <select name="user_id" class="rounded-md border-gray-300 text-sm">
                    <option value="">-- Tất cả tác nhân --</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((int) request('user_id') === $u->id)>{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>

                <select name="actor_role" class="rounded-md border-gray-300 text-sm">
                    <option value="">-- Vai trò --</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(request('actor_role') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>

                <input type="date" name="from_date" value="{{ request('from_date') }}" class="rounded-md border-gray-300 text-sm" />
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="rounded-md border-gray-300 text-sm" />

                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-md text-xs font-semibold uppercase hover:bg-gray-700">Lọc</button>
                    <a href="{{ route('admin.audit-logs.index') }}" class="px-3 py-2 bg-gray-100 text-gray-700 rounded-md text-xs font-semibold uppercase">Đặt lại</a>
                </div>
            </form>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-3 py-3 text-left">Thời gian</th>
                                <th class="px-3 py-3 text-left">Sự kiện</th>
                                <th class="px-3 py-3 text-left">Tác nhân</th>
                                <th class="px-3 py-3 text-left">Vai trò</th>
                                <th class="px-3 py-3 text-left">Đối tượng</th>
                                <th class="px-3 py-3 text-left">Chi tiết (Mới / Cũ)</th>
                                <th class="px-3 py-3 text-left">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($auditLogs as $log)
                                <tr class="hover:bg-gray-50 align-top">
                                    <td class="px-3 py-2 whitespace-nowrap text-gray-600">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                                    <td class="px-3 py-2 font-mono font-semibold text-gray-900">{{ $log->action }}</td>
                                    <td class="px-3 py-2">{{ $log->user?->email ?? 'Khách / Hệ thống' }}</td>
                                    <td class="px-3 py-2">{{ $log->actor_role ?? '-' }}</td>
                                    <td class="px-3 py-2 font-mono">
                                        @if ($log->target_type)
                                            {{ class_basename($log->target_type) }}#{{ $log->target_id }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 font-mono text-gray-700 max-w-md break-words">
                                        @if ($log->old_values)
                                            <div>Cũ: {{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }}</div>
                                        @endif
                                        @if ($log->new_values)
                                            <div>Mới: {{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-gray-500">{{ $log->ip_address }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-gray-500">Không có bản ghi nhật ký phù hợp.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-gray-100">
                    {{ $auditLogs->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
