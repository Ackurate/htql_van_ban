<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Danh sách Văn bản
            </h2>
            @can('create', App\Models\Document::class)
                <a href="{{ route('documents.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                    + Tạo văn bản
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md text-sm">
                    {{ session('status') }}
                </div>
            @endif

            <form method="GET" action="{{ route('documents.index') }}" class="bg-white p-4 rounded-lg shadow-sm grid grid-cols-1 md:grid-cols-6 gap-3">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Số hiệu / trích yếu..."
                       class="rounded-md border-gray-300 text-sm md:col-span-2" />

                <select name="type" class="rounded-md border-gray-300 text-sm">
                    <option value="">-- Loại văn bản --</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>

                <select name="status" class="rounded-md border-gray-300 text-sm">
                    <option value="">-- Trạng thái --</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>

                <select name="confidentiality" class="rounded-md border-gray-300 text-sm">
                    <option value="">-- Độ mật --</option>
                    @foreach ($confidentialities as $level)
                        <option value="{{ $level->value }}" @selected(request('confidentiality') === $level->value)>{{ $level->label() }}</option>
                    @endforeach
                </select>

                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-md text-xs font-semibold uppercase hover:bg-gray-700">Lọc</button>
                    <a href="{{ route('documents.index') }}" class="px-3 py-2 bg-gray-100 text-gray-700 rounded-md text-xs font-semibold uppercase hover:bg-gray-200">Đặt lại</a>
                </div>

                <div class="md:col-span-3">
                    <select name="department_id" class="w-full rounded-md border-gray-300 text-sm">
                        <option value="">-- Tất cả phòng ban --</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}" @selected((int) request('department_id') === $dept->id)>{{ $dept->code }} - {{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>

                @if (Auth::user()->isStaff())
                    <div class="md:col-span-3 flex items-center">
                        <label class="inline-flex items-center text-sm text-gray-700">
                            <input type="checkbox" name="assigned" value="me" @checked(request('assigned') === 'me') class="rounded border-gray-300 text-indigo-600 me-2">
                            Chỉ hiển thị văn bản được giao cho tôi
                        </label>
                    </div>
                @endif
            </form>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-4 py-3 text-left">Số hiệu</th>
                                <th class="px-4 py-3 text-left">Trích yếu</th>
                                <th class="px-4 py-3 text-left">Loại</th>
                                <th class="px-4 py-3 text-left">Phòng ban</th>
                                <th class="px-4 py-3 text-left">Độ mật</th>
                                <th class="px-4 py-3 text-left">Trạng thái</th>
                                <th class="px-4 py-3 text-left">Ngày ban hành</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($documents as $doc)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $doc->document_number }}</td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('documents.show', $doc) }}" class="text-indigo-600 hover:underline font-medium">
                                            {{ $doc->title }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-3">{{ $doc->type?->label() }}</td>
                                    <td class="px-4 py-3">
                                        {{ $doc->department?->code ?? '-' }}
                                        @if ($doc->targetDepartment)
                                            → {{ $doc->targetDepartment->code }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">{{ $doc->confidentiality?->label() }}</td>
                                    <td class="px-4 py-3">{{ $doc->status?->label() }}</td>
                                    <td class="px-4 py-3 text-gray-500">{{ $doc->issued_date?->format('d/m/Y') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-gray-500">Không có văn bản phù hợp.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-gray-100">
                    {{ $documents->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
