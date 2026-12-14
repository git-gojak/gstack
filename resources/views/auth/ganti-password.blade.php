<x-layouts.app title="Ganti Password" :sumber="auth()->user()->email">
    <div class="max-w-sm rounded-2xl border border-line bg-panel p-5">
        @if (session('pesan'))
            <p class="mb-4 rounded-[10px] border border-line bg-input p-3 text-sm text-ok" role="status">{{ session('pesan') }}</p>
        @endif
        <form method="POST" action="{{ route('akun.password') }}" class="flex flex-col gap-4">
            @csrf
            <x-field name="current_password" label="Password lama" type="password" autocomplete="current-password" required />
            <x-field name="password" label="Password baru (minimal 8 karakter)" type="password" autocomplete="new-password" minlength="8" required />
            <x-field name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" minlength="8" required />
            <x-button>Simpan password</x-button>
        </form>
    </div>
</x-layouts.app>
