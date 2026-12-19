<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a
                href="{{ route('admin.users.index') }}"
                aria-label="Quay lại danh sách người dùng"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-hairline bg-surface text-ink-secondary hover:bg-hover hover:text-ink transition-colors duration-150 ease-archival"
            >
                <x-icon name="arrow-left" size="16" />
            </a>
            <div class="min-w-0">
                <h1 class="text-lg font-medium text-ink truncate">Cập nhật Người dùng: {{ $user->name }}</h1>
                <p class="text-xs text-ink-secondary truncate">{{ $user->email }}</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-3xl">
        <div class="archival-card p-6">
            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="name" value="Họ và tên" />
                        <x-text-input id="name" name="name" type="text" class="w-full" :value="old('name', $user->name)" required />
                        <x-input-error :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <x-input-label for="email" value="Email đăng nhập" />
                        <x-text-input id="email" name="email" type="email" class="w-full" :value="old('email', $user->email)" required />
                        <x-input-error :messages="$errors->get('email')" />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="role" value="Vai trò hệ thống" />
                        <select id="role" name="role" class="min-h-[42px] w-full">
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('role')" />
                    </div>

                    <div>
                        <x-input-label for="department_id" value="Đơn vị trực thuộc" />
                        <select id="department_id" name="department_id" class="min-h-[42px] w-full">
                            <option value="">Không thuộc đơn vị cụ thể (Toàn Trường)</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}" @selected((int) old('department_id', $user->department_id) === $dept->id)>
                                    {{ $dept->code }} — {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('department_id')" />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-hairline">
                    <div>
                        <x-input-label for="password" value="Mật khẩu mới (để trống nếu giữ nguyên)" />
                        <x-text-input id="password" name="password" type="password" class="w-full" />
                        <x-input-error :messages="$errors->get('password')" />
                    </div>

                    <div>
                        <x-input-label for="password_confirmation" value="Xác nhận mật khẩu mới" />
                        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="w-full" />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-hairline">
                    <a
                        href="{{ route('admin.users.index') }}"
                        class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-lg border border-hairline bg-surface hover:bg-hover text-sm font-medium text-ink transition-colors duration-150 ease-archival"
                    >
                        Hủy
                    </a>
                    <x-primary-button>Lưu thay đổi</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
