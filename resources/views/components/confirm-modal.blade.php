@props([
    'title' => 'Konfirmasi',
    'description' => 'Apakah Anda yakin ingin melanjutkan?',
    'action' => '#',
    'method' => 'DELETE',
    'confirmLabel' => 'Hapus',
])

<div x-data="{ open: false }" class="inline-flex">
    <span x-on:click="open = true">{{ $trigger }}</span>

    <div x-cloak x-show="open" x-on:keydown.escape.window="open = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         role="dialog" aria-modal="true" aria-label="{{ $title }}">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm"
             x-on:click="open = false"
             x-transition:enter="transition duration-200 ease-out"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition duration-150 ease-in"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"></div>

        <div class="ui-card relative w-full max-w-md p-6"
             x-transition:enter="transition duration-200 ease-out"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition duration-150 ease-in"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                <x-icon name="trash" class="h-5 w-5" />
            </div>
            <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $description }}</p>

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <x-button variant="secondary" @click="open = false">Batal</x-button>
                <form method="POST" action="{{ $action }}">
                    @csrf
                    @method($method)
                    <x-button variant="danger" type="submit">{{ $confirmLabel }}</x-button>
                </form>
            </div>
        </div>
    </div>
</div>
