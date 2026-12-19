<x-layouts.auth title="Atur ulang password">
    <p class="mb-4 text-sm text-muted">Isi email Admin. Kami kirim tautan untuk membuat password baru.</p>
    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="username" required />
        <x-button>Kirim tautan</x-button>
    </form>
    <a href="{{ route('login') }}" wire:navigate class="mt-3 flex min-h-11 items-center justify-center text-sm underline">Kembali ke halaman masuk</a>
</x-layouts.auth>
