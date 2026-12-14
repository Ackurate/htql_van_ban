<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $document->document_number }} — {{ $document->title }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $document->type?->label() }} · Độ mật: {{ $document->confidentiality?->label() }} · Trạng thái: {{ $document->status?->label() }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                @can('update', $document)
                    <a href="{{ route('documents.edit', $document) }}" class="px-3 py-2 bg-gray-100 text-gray-800 rounded-md text-xs font-semibold uppercase hover:bg-gray-200">
                        Chỉnh sửa
                    </a>
                @endcan

                @can('submit', $document)
                    <form method="POST" action="{{ route('documents.submit', $document) }}">
                        @csrf
                        <button type="submit" class="px-3 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-indigo-700">
                            Trình duyệt
                        </button>
                    </form>
                @endcan

                @can('delete', $document)
                    <form method="POST" action="{{ route('documents.destroy', $document) }}" onsubmit="return confirm('Xác nhận xóa văn bản này?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-2 bg-red-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-red-700">
                            Xóa
                        </button>
                    </form>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md text-sm">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div><span class="text-gray-500">Phòng chủ trì:</span> <strong>{{ $document->department?->name ?? '-' }}</strong></div>
                    <div><span class="text-gray-500">Phòng nhận (nội bộ):</span> <strong>{{ $document->targetDepartment?->name ?? '-' }}</strong></div>
                    <div><span class="text-gray-500">Ngày ban hành:</span> <strong>{{ $document->issued_date?->format('d/m/Y') }}</strong></div>
                    <div><span class="text-gray-500">Hạn xử lý:</span> <strong>{{ $document->deadline?->format('d/m/Y') ?? 'Không có' }}</strong></div>
                    <div><span class="text-gray-500">Người tạo:</span> <strong>{{ $document->creator?->name }}</strong></div>
                    <div><span class="text-gray-500">Lãnh đạo duyệt:</span> <strong>{{ $document->approver?->name ?? '-' }}</strong></div>
                </div>

                @if ($document->summary)
                    <div class="pt-4 border-t border-gray-100">
                        <h3 class="text-sm font-semibold text-gray-700 mb-1">Tóm tắt nội dung</h3>
                        <p class="text-sm text-gray-800 whitespace-pre-line">{{ $document->summary }}</p>
                    </div>
                @endif

                @if ($document->approval_note)
                    <div class="pt-4 border-t border-gray-100">
                        <h3 class="text-sm font-semibold text-gray-700 mb-1">Ý kiến chỉ đạo / Lý do từ chối</h3>
                        <p class="text-sm text-gray-800 whitespace-pre-line">{{ $document->approval_note }}</p>
                    </div>
                @endif
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-base font-semibold text-gray-900 mb-3">Tệp đính kèm</h3>
                @if ($document->attachments->isEmpty())
                    <p class="text-sm text-gray-500">Chưa có tệp đính kèm.</p>
                @else
                    <ul class="divide-y divide-gray-100 text-sm">
                        @foreach ($document->attachments as $attachment)
                            <li class="py-3 flex items-center justify-between gap-4">
                                <div>
                                    <div class="font-medium text-gray-900">{{ $attachment->original_name }}</div>
                                    <div class="text-xs text-gray-500">
                                        {{ $attachment->mime_type }} · {{ number_format($attachment->file_size / 1024, 1) }} KB · SHA-256: <span class="font-mono">{{ substr($attachment->file_hash, 0, 16) }}...</span>
                                    </div>
                                </div>
                                @can('downloadAttachment', $document)
                                    <a href="{{ route('documents.attachments.download', [$document, $attachment]) }}"
                                       class="px-3 py-1.5 bg-indigo-50 text-indigo-700 rounded-md text-xs font-semibold hover:bg-indigo-100">
                                        Tải xuống
                                    </a>
                                @else
                                    <span class="text-xs text-gray-400">Không có quyền tải</span>
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @can('approve', $document)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white shadow-sm sm:rounded-lg p-6">
                        <h3 class="text-base font-semibold text-gray-900 mb-3">Phê duyệt &amp; Giao xử lý</h3>
                        <form method="POST" action="{{ route('documents.approve', $document) }}" class="space-y-4">
                            @csrf
                            <div>
                                <x-input-label for="approval_note" value="Ý kiến chỉ đạo" />
                                <textarea id="approval_note" name="approval_note" rows="3" class="mt-1 block w-full rounded-md border-gray-300 text-sm">{{ old('approval_note') }}</textarea>
                                <x-input-error :messages="$errors->get('approval_note')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="assignee_ids" value="Phân công chuyên viên (bỏ trống nếu chỉ lưu hành/thông báo)" />
                                <select id="assignee_ids" name="assignee_ids[]" multiple size="4" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                    @foreach ($staffCandidates as $staff)
                                        <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->department?->code ?? 'N/A' }})</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('assignee_ids')" class="mt-1" />
                                @foreach ($errors->get('assignee_ids.*') as $messages)
                                    <x-input-error :messages="$messages" class="mt-1" />
                                @endforeach
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <x-input-label for="permission" value="Quyền hạn" />
                                    <select id="permission" name="permission" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                        <option value="process">Xử lý</option>
                                        <option value="view">Chỉ xem</option>
                                    </select>
                                </div>
                                <div>
                                    <x-input-label for="instruction" value="Ghi chú giao việc" />
                                    <x-text-input id="instruction" name="instruction" type="text" class="mt-1 block w-full text-sm" :value="old('instruction')" />
                                </div>
                            </div>

                            <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-emerald-700">
                                Phê duyệt văn bản
                            </button>
                        </form>
                    </div>

                    <div class="bg-white shadow-sm sm:rounded-lg p-6">
                        <h3 class="text-base font-semibold text-red-700 mb-3">Từ chối văn bản</h3>
                        <form method="POST" action="{{ route('documents.reject', $document) }}" class="space-y-4">
                            @csrf
                            <div>
                                <x-input-label for="reject_note" value="Lý do từ chối (bắt buộc)" />
                                <textarea id="reject_note" name="approval_note" rows="4" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">{{ old('approval_note') }}</textarea>
                                <x-input-error :messages="$errors->get('approval_note')" class="mt-1" />
                            </div>

                            <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-red-700">
                                Từ chối &amp; Trả về Văn thư
                            </button>
                        </form>
                    </div>
                </div>
            @endcan
            @if ($document->assignments->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                    <h3 class="text-base font-semibold text-gray-900">Phân công &amp; Tiến độ Xử lý</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600">
                                <tr>
                                    <th class="px-3 py-2 text-left">Chuyên viên</th>
                                    <th class="px-3 py-2 text-left">Phòng ban</th>
                                    <th class="px-3 py-2 text-left">Quyền</th>
                                    <th class="px-3 py-2 text-left">Chỉ đạo</th>
                                    <th class="px-3 py-2 text-left">Đã xem</th>
                                    <th class="px-3 py-2 text-left">Tiến độ</th>
                                    <th class="px-3 py-2 text-left">Kết quả</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($document->assignments as $assignment)
                                    <tr>
                                        <td class="px-3 py-2 font-medium">{{ $assignment->user?->name }}</td>
                                        <td class="px-3 py-2">{{ $assignment->user?->department?->code ?? '-' }}</td>
                                        <td class="px-3 py-2">{{ $assignment->permission?->label() }}</td>
                                        <td class="px-3 py-2">{{ $assignment->instruction ?? '-' }}</td>
                                        <td class="px-3 py-2">
                                            @if ($assignment->is_read)
                                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs bg-emerald-50 text-emerald-700">Đã xem</span>
                                            @else
                                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-600">Chưa xem</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs bg-indigo-50 text-indigo-700">
                                                {{ $assignment->status?->label() }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 text-gray-700">{{ $assignment->progress_note ?? '-' }}</td>
                                    </tr>

                                    @can('process', [$document, $assignment])
                                        <tr class="bg-indigo-50/40">
                                            <td colspan="7" class="px-4 py-4">
                                                <form method="POST" action="{{ route('documents.assignments.progress', [$document, $assignment]) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                                                    @csrf
                                                    <div>
                                                        <x-input-label for="status_{{ $assignment->id }}" value="Cập nhật trạng thái" />
                                                        <select id="status_{{ $assignment->id }}" name="status" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                                            <option value="in_progress" @selected($assignment->status?->value === 'in_progress')>Đang xử lý</option>
                                                            <option value="completed">Hoàn thành</option>
                                                        </select>
                                                    </div>
                                                    <div class="md:col-span-2">
                                                        <x-input-label for="progress_note_{{ $assignment->id }}" value="Báo cáo kết quả (bắt buộc khi Hoàn thành)" />
                                                        <x-text-input id="progress_note_{{ $assignment->id }}" name="progress_note" type="text" class="mt-1 block w-full text-sm" :value="old('progress_note', $assignment->progress_note)" />
                                                        <x-input-error :messages="$errors->get('progress_note')" class="mt-1" />
                                                    </div>
                                                    <div>
                                                        <button type="submit" class="w-full px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-indigo-700">
                                                            Lưu tiến độ
                                                        </button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    @endcan
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
