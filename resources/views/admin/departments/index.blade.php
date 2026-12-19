<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-lg font-medium text-ink truncate">Quản lý Đơn vị trực thuộc</h1>
                <p class="text-xs text-ink-secondary tabular">{{ $departments->count() }} Khoa, Phòng, Trung tâm thuộc Trường</p>
            </div>
        </div>
    </x-slot>

    <div
        class="space-y-6"
        x-data="{
            editTarget: null,
            editCode: '',
            editName: '',
            editActive: '1',
            openEditModal(dept) {
                this.editTarget = dept;
                this.editCode = dept.code;
                this.editName = dept.name;
                this.editActive = dept.is_active ? '1' : '0';
                this.$dispatch('open-modal', 'edit-department-modal');
            }
        }"
    >
        @if (session('status'))
            <x-alert type="success">{{ session('status') }}</x-alert>
        @endif

        {{-- Create Department Card --}}
        <section class="archival-card p-6">
            <h2 class="text-base font-medium text-ink mb-4">Thêm đơn vị trực thuộc mới</h2>
            <form method="POST" action="{{ route('admin.departments.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                @csrf
                <div class="md:col-span-3">
                    <x-input-label for="code" value="Mã đơn vị (VD: K_CNTT)" />
                    <x-text-input id="code" name="code" type="text" class="w-full font-mono" :value="old('code')" placeholder="P_KHTC" required />
                    <x-input-error :messages="$errors->get('code')" />
                </div>

                <div class="md:col-span-6">
                    <x-input-label for="name" value="Tên đơn vị" />
                    <x-text-input id="name" name="name" type="text" class="w-full" :value="old('name')" placeholder="Phòng Kế hoạch - Tài chính" required />
                    <x-input-error :messages="$errors->get('name')" />
                </div>

                <div class="md:col-span-3 md:pt-[27px]">
                    <x-primary-button class="w-full min-h-[42px]">
                        <x-icon name="plus" size="16" />
                        <span>Thêm đơn vị</span>
                    </x-primary-button>
                </div>
            </form>
        </section>

        {{-- Departments Table --}}
        <section class="archival-card overflow-hidden">
            @if ($departments->isEmpty())
                <x-empty-state icon="building-2" title="Chưa có đơn vị trực thuộc nào" />
            @else
                <div class="overflow-x-auto">
                    <table class="archival-table">
                        <thead>
                            <tr>
                                <th>Mã đơn vị</th>
                                <th>Tên đơn vị trực thuộc</th>
                                <th>Nhân sự</th>
                                <th>Trạng thái</th>
                                <th class="text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($departments as $dept)
                                <tr>
                                    <td class="whitespace-nowrap font-mono text-[13px] font-medium text-ink">{{ $dept->code }}</td>
                                    <td class="font-medium text-ink">{{ $dept->name }}</td>
                                    <td class="whitespace-nowrap font-mono text-ink-secondary tabular">{{ number_format($dept->users_count) }}</td>
                                    <td class="whitespace-nowrap">
                                        @if ($dept->is_active)
                                            <x-badge tone="positive" dot>Hoạt động</x-badge>
                                        @else
                                            <x-badge tone="neutral" dot>Ngừng</x-badge>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap text-right">
                                        <button
                                            type="button"
                                            x-on:click="openEditModal(@js([
                                                'code' => $dept->code,
                                                'name' => $dept->name,
                                                'is_active' => (bool) $dept->is_active,
                                                'action' => route('admin.departments.update', $dept),
                                            ]))"
                                            class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border border-hairline bg-surface hover:bg-hover text-xs font-medium text-ink transition-colors duration-150 ease-archival"
                                        >
                                            <x-icon name="pencil" size="13" class="text-ink-muted" />
                                            <span>Chỉnh sửa</span>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Edit Department Modal --}}
        <x-modal name="edit-department-modal" maxWidth="md" focusable>
            <form method="POST" :action="editTarget ? editTarget.action : '#'" class="p-6 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <h3 class="text-base font-medium text-ink">Cập nhật đơn vị trực thuộc</h3>
                    <p class="mt-0.5 text-sm text-ink-secondary">Điều chỉnh mã đơn vị, tên gọi hoặc trạng thái hoạt động.</p>
                </div>

                <div>
                    <x-input-label for="modal_dept_code" value="Mã đơn vị" />
                    <x-text-input id="modal_dept_code" name="code" type="text" x-model="editCode" class="w-full font-mono" required />
                </div>

                <div>
                    <x-input-label for="modal_dept_name" value="Tên đơn vị" />
                    <x-text-input id="modal_dept_name" name="name" type="text" x-model="editName" class="w-full" required />
                </div>

                <div>
                    <x-input-label for="modal_dept_active" value="Trạng thái" />
                    <select id="modal_dept_active" name="is_active" x-model="editActive" class="min-h-[42px] w-full">
                        <option value="1">Hoạt động</option>
                        <option value="0">Ngừng</option>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-secondary-button x-on:click="$dispatch('close')">Hủy</x-secondary-button>
                    <x-primary-button>Lưu cập nhật</x-primary-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-app-layout>
