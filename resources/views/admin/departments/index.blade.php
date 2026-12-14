<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Quản lý Phòng ban
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md text-sm">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-base font-semibold text-gray-900 mb-3">Thêm phòng ban mới</h3>
                <form method="POST" action="{{ route('admin.departments.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    @csrf
                    <div>
                        <x-input-label for="code" value="Mã phòng (VD: P_CNTT)" />
                        <x-text-input id="code" name="code" type="text" class="mt-1 block w-full" :value="old('code')" required />
                        <x-input-error :messages="$errors->get('code')" class="mt-1" />
                    </div>
                    <div class="md:col-span-2">
                        <x-input-label for="name" value="Tên phòng ban" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>
                    <div>
                        <x-primary-button class="w-full justify-center">Thêm phòng ban</x-primary-button>
                    </div>
                </form>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-4 py-3 text-left">Mã</th>
                                <th class="px-4 py-3 text-left">Tên phòng ban</th>
                                <th class="px-4 py-3 text-left">Nhân sự</th>
                                <th class="px-4 py-3 text-left">Trạng thái</th>
                                <th class="px-4 py-3 text-right">Cập nhật</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($departments as $dept)
                                <tr>
                                    <td class="px-4 py-3 font-mono font-semibold">{{ $dept->code }}</td>
                                    <td class="px-4 py-3">{{ $dept->name }}</td>
                                    <td class="px-4 py-3">{{ $dept->users_count }}</td>
                                    <td class="px-4 py-3">{{ $dept->is_active ? 'Hoạt động' : 'Ngừng' }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="{{ route('admin.departments.update', $dept) }}" class="inline-flex items-center gap-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" name="code" value="{{ $dept->code }}" class="rounded border-gray-300 text-xs py-1 px-2 w-24" required />
                                            <input type="text" name="name" value="{{ $dept->name }}" class="rounded border-gray-300 text-xs py-1 px-2 w-48" required />
                                            <select name="is_active" class="rounded border-gray-300 text-xs py-1 px-2">
                                                <option value="1" @selected($dept->is_active)>Hoạt động</option>
                                                <option value="0" @selected(! $dept->is_active)>Ngừng</option>
                                            </select>
                                            <button type="submit" class="px-2.5 py-1 bg-gray-800 text-white rounded text-xs font-semibold">Lưu</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
