@props(['title'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }} · GLaravel</title>

    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/icons/app-icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <meta name="theme-color" content="#f5f5f4" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0f0e0d" media="(prefers-color-scheme: dark)">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="GLaravel">

    <script>
        (function () {
            var t = null;
            try { t = localStorage.getItem('theme'); } catch (e) {}
            var dark = t === 'dark' || (t !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
        })();
    </script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-main font-sans text-ink antialiased">
    <div class="mx-auto flex min-h-dvh w-full max-w-sm flex-col justify-center p-4">
        <div class="mb-5 flex items-center justify-between gap-3">
            <a href="{{ route('dashboard') }}" wire:navigate class="flex min-h-11 items-center gap-3">
                <span class="grid size-10 place-items-center rounded-xl bg-primary font-bold text-on-primary">GL</span>
                <span class="font-bold">GLaravel</span>
            </a>
            <x-theme-toggle />
        </div>
        <main class="rounded-2xl border border-line bg-panel p-5">
            <h1 class="mb-4 text-xl font-bold">{{ $title }}</h1>
            @if (session('pesan'))
                <p class="mb-4 rounded-[10px] border border-line bg-input p-3 text-sm" role="status">{{ session('pesan') }}</p>
            @endif
            {{ $slot }}
        </main>
        <a href="{{ route('dashboard') }}" wire:navigate class="mt-3 flex min-h-11 items-center justify-center text-sm text-muted underline">Kembali ke dasbor</a>
    </div>

    @livewireScripts
</body>
</html>
