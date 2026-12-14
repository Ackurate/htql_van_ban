<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-lg font-medium text-ink">Hồ sơ cá nhân</h1>
            <p class="text-xs text-ink-secondary">Quản lý thông tin tài khoản, mật khẩu và bảo mật cá nhân</p>
        </div>
    </x-slot>

    <div class="max-w-3xl space-y-6">
        <div class="archival-card p-6">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="archival-card p-6">
            @include('profile.partials.update-password-form')
        </div>

        <div class="archival-card p-6">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
