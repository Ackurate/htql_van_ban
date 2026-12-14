<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-xl font-medium text-ink">Xác minh địa chỉ email</h2>
        <p class="mt-1 text-sm text-ink-secondary">
            Vui lòng kiểm tra hộp thư và nhấp vào liên kết xác minh đã gửi để hoàn tất kích hoạt tài khoản.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <x-alert type="success" :dismissible="false" class="mb-4">
            Liên kết xác minh mới đã được gửi tới địa chỉ email của bạn.
        </x-alert>
    @endif

    <div class="flex items-center justify-between gap-3 pt-2">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>
                Gửi lại email xác minh
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-ink-secondary hover:text-ink underline">
                Đăng xuất
            </button>
        </form>
    </div>
</x-guest-layout>
