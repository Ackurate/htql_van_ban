<section class="space-y-4">
    <header>
        <h2 class="text-base font-medium text-ink">Xóa tài khoản</h2>
        <p class="mt-1 text-sm text-ink-secondary">
            Khi xóa tài khoản, toàn bộ thông tin liên quan sẽ bị gỡ bỏ vĩnh viễn. Hãy xác nhận kỹ trước khi thực hiện.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Xóa tài khoản</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 space-y-4">
            @csrf
            @method('delete')

            <div>
                <h3 class="text-base font-medium text-ink">Xác nhận xóa tài khoản?</h3>
                <p class="mt-1 text-sm text-ink-secondary">
                    Vui lòng nhập mật khẩu hiện tại để xác nhận thao tác xóa vĩnh viễn tài khoản của bạn.
                </p>
            </div>

            <div>
                <x-input-label for="delete_account_password" value="Mật khẩu" class="sr-only" />
                <x-text-input
                    id="delete_account_password"
                    name="password"
                    type="password"
                    class="w-full"
                    placeholder="Nhập mật khẩu để xác nhận"
                />
                <x-input-error :messages="$errors->userDeletion->get('password')" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-secondary-button x-on:click="$dispatch('close')">Hủy</x-secondary-button>
                <x-danger-button>Xác nhận xóa</x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
