<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Profil Akun</h2>
        <p class="mt-1 text-sm text-slate-500">Kelola data pribadi dan kata sandi akun Anda.</p>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-card><div class="max-w-xl">@include('profile.partials.update-profile-information-form')</div></x-card>
        <x-card><div class="max-w-xl">@include('profile.partials.update-password-form')</div></x-card>
        <x-card><div class="max-w-xl">@include('profile.partials.delete-user-form')</div></x-card>
    </div>
</x-app-layout>
