<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-xl font-medium text-ink">Xác nhận mật khẩu</h2>
        <p class="mt-1 text-sm text-ink-secondary">
            Đây là khu vực bảo mật. Vui lòng nhập lại mật khẩu trước khi tiếp tục.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="password" value="Mật khẩu" />
            <x-text-input id="password" class="block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="pt-2">
            <x-primary-button class="w-full min-h-[44px]">
                Xác nhận
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
