<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Hàng chờ Phê duyệt Văn bản
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-4 py-3 text-left">Số hiệu</th>
                                <th class="px-4 py-3 text-left">Trích yếu</th>
                                <th class="px-4 py-3 text-left">Loại</th>
                                <th class="px-4 py-3 text-left">Độ mật</th>
                                <th class="px-4 py-3 text-left">Người trình</th>
                                <th class="px-4 py-3 text-left">Ngày ban hành</th>
                                <th class="px-4 py-3 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($documents as $doc)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $doc->document_number }}</td>
                                    <td class="px-4 py-3">{{ $doc->title }}</td>
                                    <td class="px-4 py-3">{{ $doc->type?->label() }}</td>
                                    <td class="px-4 py-3">{{ $doc->confidentiality?->label() }}</td>
                                    <td class="px-4 py-3">{{ $doc->creator?->name }}</td>
                                    <td class="px-4 py-3">{{ $doc->issued_date?->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('documents.show', $doc) }}"
                                           class="px-3 py-1.5 bg-indigo-600 text-white rounded-md text-xs font-semibold hover:bg-indigo-700">
                                            Xem &amp; Duyệt
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-gray-500">Không có văn bản nào đang chờ duyệt.</td>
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
