<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Quản lý Tài khoản Người dùng
            </h2>
            <a href="{{ route('admin.users.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-indigo-700">
                + Thêm tài khoản
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md text-sm">{{ session('status') }}</div>
            @endif
            <x-input-error :messages="$errors->get('lock')" />

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-4 py-3 text-left">Họ tên</th>
                                <th class="px-4 py-3 text-left">Email</th>
                                <th class="px-4 py-3 text-left">Vai trò</th>
                                <th class="px-4 py-3 text-left">Phòng ban</th>
                                <th class="px-4 py-3 text-left">Trạng thái</th>
                                <th class="px-4 py-3 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($users as $u)
                                <tr>
                                    <td class="px-4 py-3 font-medium">{{ $u->name }}</td>
                                    <td class="px-4 py-3">{{ $u->email }}</td>
                                    <td class="px-4 py-3">{{ $u->role?->label() }}</td>
                                    <td class="px-4 py-3">{{ $u->department?->name ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($u->isActive())
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs bg-emerald-50 text-emerald-700">Hoạt động</span>
                                        @else
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs bg-red-50 text-red-700">Đã khóa</span>
                                            @if ($u->locked_reason)
                                                <div class="text-xs text-gray-500 mt-0.5">{{ $u->locked_reason }}</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right space-x-2">
                                        <a href="{{ route('admin.users.edit', $u) }}" class="text-indigo-600 hover:underline text-xs font-semibold">Sửa</a>

                                        @if ($u->isActive() && ! Auth::user()->is($u))
                                            <form method="POST" action="{{ route('admin.users.lock', $u) }}" class="inline-flex items-center gap-1">
                                                @csrf
                                                <input type="text" name="locked_reason" placeholder="Lý do khóa..." required class="rounded-md border-gray-300 text-xs py-1 px-2 w-36" />
                                                <button type="submit" class="px-2.5 py-1 bg-red-600 text-white rounded text-xs font-semibold hover:bg-red-700">Khóa</button>
                                            </form>
                                        @elseif (! $u->isActive())
                                            <form method="POST" action="{{ route('admin.users.unlock', $u) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 bg-emerald-600 text-white rounded text-xs font-semibold hover:bg-emerald-700">Mở khóa</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-gray-100">{{ $users->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
