<section class="space-y-5">
    <header>
        <h3 class="text-base font-semibold text-rose-700">Hapus Akun</h3>
        <p class="mt-1 text-sm leading-relaxed text-slate-500">
            Setelah akun dihapus, seluruh data terkait akan dihapus permanen. Unduh data yang ingin Anda simpan terlebih dahulu.
        </p>
    </header>

    <x-button variant="danger"
              x-data=""
              x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">Hapus Akun</x-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-base font-semibold text-slate-900">Yakin ingin menghapus akun?</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Tindakan ini tidak dapat dibatalkan. Masukkan kata sandi Anda untuk mengonfirmasi penghapusan akun.
            </p>

            <div class="mt-5">
                <x-input-label for="password" value="{{ __('Kata Sandi') }}" class="sr-only" />
                <x-text-input id="password" name="password" type="password" class="w-3/4" placeholder="Kata sandi" />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <x-button variant="secondary" x-on:click="$dispatch('close')">Batal</x-button>
                <x-button variant="danger" type="submit">Hapus Akun</x-button>
            </div>
        </form>
    </x-modal>
</section>
