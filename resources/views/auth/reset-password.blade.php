<x-layouts.auth title="Password baru">
    @if ($token === '' && ! old('token'))
        <p class="mb-4 text-sm text-bad" role="alert">Tautan tidak berlaku atau sudah kedaluwarsa.</p>
        <a href="{{ route('password.request') }}" wire:navigate class="flex min-h-11 items-center justify-center text-sm underline">Minta tautan baru</a>
    @else
        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
            @csrf
            <input type="hidden" name="token" value="{{ old('token', $token) }}">
            <x-field name="password" label="Password baru (minimal 8 karakter)" type="password" autocomplete="new-password" minlength="8" required />
            <x-field name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" minlength="8" required />
            <x-button>Simpan password</x-button>
        </form>
        <a href="{{ route('password.request') }}" wire:navigate class="mt-3 flex min-h-11 items-center justify-center text-sm underline">Minta tautan baru</a>
    @endif
</x-layouts.auth>
