<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Tiếp nhận / Tạo mới Văn bản
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="document_number" value="Số hiệu văn bản" />
                            <x-text-input id="document_number" name="document_number" type="text" class="mt-1 block w-full" :value="old('document_number')" required />
                            <x-input-error :messages="$errors->get('document_number')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="type" value="Loại văn bản" />
                            <select id="type" name="type" class="mt-1 block w-full rounded-md border-gray-300">
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('type')" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="title" value="Trích yếu nội dung" />
                        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title')" required />
                        <x-input-error :messages="$errors->get('title')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="summary" value="Tóm tắt chi tiết" />
                        <textarea id="summary" name="summary" rows="3" class="mt-1 block w-full rounded-md border-gray-300">{{ old('summary') }}</textarea>
                        <x-input-error :messages="$errors->get('summary')" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="department_id" value="Phòng ban chủ trì" />
                            <select id="department_id" name="department_id" class="mt-1 block w-full rounded-md border-gray-300" required>
                                <option value="">-- Chọn phòng ban --</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}" @selected((int) old('department_id') === $dept->id)>{{ $dept->code }} - {{ $dept->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('department_id')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="target_department_id" value="Phòng nhận (nếu Nội bộ)" />
                            <select id="target_department_id" name="target_department_id" class="mt-1 block w-full rounded-md border-gray-300">
                                <option value="">-- Không áp dụng --</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}" @selected((int) old('target_department_id') === $dept->id)>{{ $dept->code }} - {{ $dept->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('target_department_id')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="confidentiality" value="Độ mật" />
                            <select id="confidentiality" name="confidentiality" class="mt-1 block w-full rounded-md border-gray-300">
                                @foreach ($confidentialities as $level)
                                    <option value="{{ $level->value }}" @selected(old('confidentiality', 'normal') === $level->value)>{{ $level->label() }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('confidentiality')" class="mt-1" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="issued_date" value="Ngày ban hành / tiếp nhận" />
                            <x-text-input id="issued_date" name="issued_date" type="date" class="mt-1 block w-full" :value="old('issued_date', now()->toDateString())" required />
                            <x-input-error :messages="$errors->get('issued_date')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="deadline" value="Hạn xử lý" />
                            <x-text-input id="deadline" name="deadline" type="date" class="mt-1 block w-full" :value="old('deadline')" />
                            <x-input-error :messages="$errors->get('deadline')" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="attachments" value="Tệp đính kèm (PDF hoặc DOCX)" />
                        <input id="attachments" name="attachments[]" type="file" multiple accept=".pdf,.docx" class="mt-1 block w-full text-sm text-gray-700" />
                        <x-input-error :messages="$errors->get('attachments')" class="mt-1" />
                        @foreach ($errors->get('attachments.*') as $messages)
                            <x-input-error :messages="$messages" class="mt-1" />
                        @endforeach
                    </div>

                    <div class="flex items-center">
                        <input id="submit_now" name="submit_now" type="checkbox" value="1" @checked(old('submit_now')) class="rounded border-gray-300 text-indigo-600 me-2" />
                        <label for="submit_now" class="text-sm text-gray-700">Gửi trình duyệt ngay sau khi lưu</label>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                        <a href="{{ route('documents.index') }}" class="px-4 py-2 bg-gray-100 rounded-md text-xs font-semibold uppercase text-gray-700">Hủy</a>
                        <x-primary-button>Lưu văn bản</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
