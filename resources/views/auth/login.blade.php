<x-layouts.auth title="Masuk Admin">
    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
        <label class="flex min-h-11 items-center gap-3 text-sm">
            <input type="checkbox" name="ingat" value="1" class="size-5 accent-primary" @checked(old('ingat'))>
            Ingat saya (7 hari)
        </label>
        <x-button>Masuk</x-button>
    </form>
    <a href="{{ route('password.request') }}" wire:navigate class="mt-3 flex min-h-11 items-center justify-center text-sm underline">Lupa password / atur password pertama</a>
</x-layouts.auth>
