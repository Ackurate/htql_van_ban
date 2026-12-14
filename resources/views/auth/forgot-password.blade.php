<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-xl font-medium text-ink">Khôi phục mật khẩu</h2>
        <p class="mt-1 text-sm text-ink-secondary">
            Nhập địa chỉ email tài khoản để nhận liên kết đặt lại mật khẩu mới.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Địa chỉ email" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="flex items-center justify-between gap-3 pt-2">
            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-sm text-ink-secondary hover:text-ink">
                <x-icon name="arrow-left" size="15" />
                <span>Quay lại đăng nhập</span>
            </a>

            <x-primary-button>
                Gửi liên kết
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
