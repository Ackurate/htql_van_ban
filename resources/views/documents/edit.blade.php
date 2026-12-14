<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a
                href="{{ route('documents.show', $document) }}"
                aria-label="Quay lại hồ sơ văn bản"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-hairline bg-surface text-ink-secondary hover:bg-hover hover:text-ink transition-colors duration-150 ease-archival"
            >
                <x-icon name="arrow-left" size="16" />
            </a>
            <div class="min-w-0">
                <h1 class="text-lg font-medium text-ink truncate">
                    Chỉnh sửa Văn bản: <span class="font-mono">{{ $document->document_number }}</span>
                </h1>
                <p class="text-xs text-ink-secondary truncate">{{ $document->title }}</p>
            </div>
        </div>
    </x-slot>

    <div
        class="max-w-4xl space-y-6"
        x-data="{
            docType: @js(old('type', $document->type->value)),
            selectedFiles: [],
            handleFiles(event) {
                this.selectedFiles = Array.from(event.target.files || []).map(f => ({
                    name: f.name,
                    size: (f.size / 1024).toFixed(1) + ' KB'
                }));
            }
        }"
    >
        <form method="POST" action="{{ route('documents.update', $document) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <section class="archival-card p-6 space-y-5">
                <div class="border-b border-hairline pb-4">
                    <h2 class="text-base font-medium text-ink">Thông tin đăng ký và phân loại</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="document_number" value="Số hiệu văn bản" />
                        <x-text-input
                            id="document_number"
                            name="document_number"
                            type="text"
                            class="w-full font-mono"
                            :value="old('document_number', $document->document_number)"
                            required
                        />
                        <x-input-error :messages="$errors->get('document_number')" />
                    </div>

                    <div>
                        <x-input-label for="type" value="Loại văn bản" />
                        <select id="type" name="type" x-model="docType" class="min-h-[42px] w-full">
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}" @selected(old('type', $document->type->value) === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('type')" />
                    </div>
                </div>

                <div>
                    <x-input-label for="title" value="Trích yếu nội dung" />
                    <x-text-input
                        id="title"
                        name="title"
                        type="text"
                        class="w-full"
                        :value="old('title', $document->title)"
                        required
                    />
                    <x-input-error :messages="$errors->get('title')" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <x-input-label for="department_id" value="Phòng ban chủ trì" />
                        <select id="department_id" name="department_id" class="min-h-[42px] w-full" required>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}" @selected((int) old('department_id', $document->department_id) === $dept->id)>
                                    {{ $dept->code }} — {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('department_id')" />
                    </div>

                    <div>
                        <x-input-label for="target_department_id" value="Phòng nhận (văn bản nội bộ)" />
                        <select
                            id="target_department_id"
                            name="target_department_id"
                            class="min-h-[42px] w-full transition-opacity duration-150"
                            :class="docType === 'internal' ? 'border-accent' : 'opacity-70'"
                        >
                            <option value="">Không áp dụng</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}" @selected((int) old('target_department_id', $document->target_department_id) === $dept->id)>
                                    {{ $dept->code }} — {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('target_department_id')" />
                    </div>

                    <div>
                        <x-input-label for="confidentiality" value="Mức độ mật" />
                        <select id="confidentiality" name="confidentiality" class="min-h-[42px] w-full">
                            @foreach ($confidentialities as $level)
                                <option value="{{ $level->value }}" @selected(old('confidentiality', $document->confidentiality->value) === $level->value)>{{ $level->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('confidentiality')" />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="issued_date" value="Ngày ban hành / tiếp nhận" />
                        <x-text-input
                            id="issued_date"
                            name="issued_date"
                            type="date"
                            class="w-full tabular"
                            :value="old('issued_date', $document->issued_date?->toDateString())"
                            required
                        />
                        <x-input-error :messages="$errors->get('issued_date')" />
                    </div>

                    <div>
                        <x-input-label for="deadline" value="Hạn xử lý" />
                        <x-text-input
                            id="deadline"
                            name="deadline"
                            type="date"
                            class="w-full tabular"
                            :value="old('deadline', $document->deadline?->toDateString())"
                        />
                        <x-input-error :messages="$errors->get('deadline')" />
                    </div>
                </div>
            </section>

            <section class="archival-card p-6 space-y-5">
                <div class="border-b border-hairline pb-4">
                    <h2 class="text-base font-medium text-ink">Nội dung chi tiết và tệp đính kèm</h2>
                </div>

                <div>
                    <x-input-label for="summary" value="Tóm tắt nội dung" />
                    <textarea
                        id="summary"
                        name="summary"
                        rows="4"
                        class="w-full rounded-lg border border-line-strong bg-surface text-ink text-sm px-3 py-2"
                    >{{ old('summary', $document->summary) }}</textarea>
                    <x-input-error :messages="$errors->get('summary')" />
                </div>

                @if ($document->attachments->isNotEmpty())
                    <div>
                        <div class="text-[13px] font-medium text-ink-secondary mb-2">Tệp đã đính kèm hiện tại</div>
                        <ul class="divide-y divide-hairline rounded-lg border border-hairline bg-raised/40">
                            @foreach ($document->attachments as $att)
                                <li class="flex items-center justify-between px-3.5 py-2.5 text-sm">
                                    <span class="inline-flex items-center gap-2 text-ink truncate">
                                        <x-icon name="paperclip" size="15" class="text-ink-muted" />
                                        <span class="truncate">{{ $att->original_name }}</span>
                                    </span>
                                    <span class="font-mono text-xs text-ink-muted tabular">{{ number_format($att->file_size / 1024, 1) }} KB</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <x-input-label for="attachments" value="Bổ sung tệp đính kèm (PDF hoặc DOCX)" />
                    <label
                        for="attachments"
                        class="mt-1 flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-line-strong bg-raised/50 hover:bg-raised px-6 py-5 text-center cursor-pointer transition-colors duration-150 ease-archival"
                    >
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-surface border border-hairline text-ink-secondary">
                            <x-icon name="upload" size="16" />
                        </div>
                        <div class="text-sm font-medium text-ink">Chọn thêm tệp PDF hoặc DOCX</div>
                        <input
                            id="attachments"
                            name="attachments[]"
                            type="file"
                            multiple
                            accept=".pdf,.docx"
                            x-on:change="handleFiles($event)"
                            class="sr-only"
                        />
                    </label>

                    <template x-if="selectedFiles.length > 0">
                        <ul class="mt-3 divide-y divide-hairline rounded-lg border border-hairline bg-surface">
                            <template x-for="file in selectedFiles" :key="file.name">
                                <li class="flex items-center justify-between px-3.5 py-2.5 text-sm">
                                    <span class="inline-flex items-center gap-2 text-ink truncate">
                                        <x-icon name="paperclip" size="15" class="text-ink-muted" />
                                        <span class="truncate" x-text="file.name"></span>
                                    </span>
                                    <span class="font-mono text-xs text-ink-muted tabular" x-text="file.size"></span>
                                </li>
                            </template>
                        </ul>
                    </template>

                    @foreach ($errors->get('attachments.*') as $messages)
                        <x-input-error :messages="$messages" />
                    @endforeach
                </div>
            </section>

            <div class="flex items-center justify-end gap-3">
                <a
                    href="{{ route('documents.show', $document) }}"
                    class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-lg border border-hairline bg-surface hover:bg-hover text-sm font-medium text-ink transition-colors duration-150 ease-archival"
                >
                    Hủy
                </a>
                <x-primary-button>Cập nhật văn bản</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
