<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-ink">Đăng nhập hệ thống</h2>
        <p class="mt-1 text-sm text-ink-secondary">Sử dụng tài khoản nội bộ VLUTE được cấp để truy cập không gian làm việc.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Địa chỉ email" />
            <x-text-input
                id="email"
                class="block w-full"
                type="email"
                name="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
                placeholder="canbo@vlute.edu.vn"
            />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div x-data="{ showPassword: false }">
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-[13px] font-medium text-ink-secondary">Mật khẩu</label>
                @if (Route::has('password.request'))
                    <a class="text-xs font-medium text-accent-text hover:underline" href="{{ route('password.request') }}">
                        Quên mật khẩu
                    </a>
                @endif
            </div>

            <div class="relative">
                <input
                    id="password"
                    :type="showPassword ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="current-password"
                    class="min-h-[42px] w-full rounded-lg border border-line-strong bg-surface text-ink text-sm ps-3 pe-10 py-2 placeholder:text-ink-muted focus:border-accent focus:ring-1 focus:ring-accent transition-[border-color,background-color] duration-150 ease-archival"
                />
                <button
                    type="button"
                    x-on:click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-ink-muted hover:text-ink transition-colors duration-150 ease-archival"
                >
                    <span x-show="!showPassword"><x-icon name="eye" size="16" /></span>
                    <span x-show="showPassword" style="display: none;"><x-icon name="eye-off" size="16" /></span>
                </button>
            </div>

            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="flex items-center justify-between pt-1">
            <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
                <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-line-strong" name="remember">
                <span class="text-sm text-ink-secondary">Ghi nhớ phiên đăng nhập</span>
            </label>
        </div>

        <div class="pt-2">
            <x-primary-button class="w-full min-h-[44px]">
                Đăng nhập
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
