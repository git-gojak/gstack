@props(['title' => 'Dashboard', 'subtitle' => null, 'sumber' => 'Data contoh'])

@php
    // Halaman yang belum dibuat ditandai 'url' => null.
    $menu = [
        'dashboard' => ['label' => 'Dashboard', 'pendek' => 'Home', 'ikon' => 'layout-dashboard', 'url' => route('dashboard')],
        'komputer' => ['label' => 'Komputer', 'pendek' => 'Komputer', 'ikon' => 'device-desktop', 'url' => route('komputer')],
        'printer' => ['label' => 'Printer', 'pendek' => 'Printer', 'ikon' => 'printer', 'url' => route('printer')],
        'maintenance' => ['label' => 'Maintenance', 'pendek' => 'Maintenance', 'ikon' => 'tool', 'url' => route('maintenance')],
        'panduan' => ['label' => 'Panduan', 'pendek' => 'Panduan', 'ikon' => 'book', 'url' => route('panduan')],
    ];
    $bawah = ['dashboard', 'komputer', 'qr', 'printer', 'maintenance'];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }} · GLaravel</title>

    {{-- PWA (PRD F12, opsional): supaya bisa dipasang di layar utama HP. --}}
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
<body
    class="bg-main font-sans text-ink antialiased"
    x-data="{ pesan: '', waktu: null }"
    x-on:belum-tersedia="pesan = $event.detail + ' belum tersedia.'; clearTimeout(waktu); waktu = setTimeout(() => pesan = '', 2500)"
>
    <div class="flex min-h-dvh">
        <aside class="hidden w-58 shrink-0 border-r border-line bg-panel px-4 py-5 lg:block">
            <div class="mb-7 flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-xl bg-primary text-base font-bold text-on-primary">GL</span>
                <span class="leading-tight">
                    <span class="block font-bold">GLaravel</span>
                    <span class="text-xs text-muted">IT Operations</span>
                </span>
            </div>
            <nav aria-label="Menu utama" class="flex flex-col gap-1">
                @foreach ($menu as $item)
                    @php($aktif = $item['label'] === $title)
                    <{{ $item['url'] ? 'a' : 'button' }}
                        @if ($item['url']) href="{{ $item['url'] }}" wire:navigate @else type="button" x-on:click="$dispatch('belum-tersedia', '{{ $item['label'] }}')" @endif
                        @if ($aktif) aria-current="page" @endif
                        @class([
                            'flex min-h-11 cursor-pointer items-center gap-3 rounded-[10px] px-3 text-left text-[15px]',
                            'bg-line font-semibold' => $aktif,
                            'text-muted' => ! $aktif,
                        ])
                    >
                        <x-dynamic-component :component="'tabler-'.$item['ikon']" class="size-5" aria-hidden="true" />
                        {{ $item['label'] }}
                    </{{ $item['url'] ? 'a' : 'button' }}>
                @endforeach
            </nav>
        </aside>

        <div class="min-w-0 flex-1 pb-24 lg:pb-0">
            <header class="flex items-center justify-between gap-2 p-4 lg:px-7 lg:pt-5 lg:pb-4">
                <div class="flex min-w-0 items-center gap-2.5 lg:gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary font-bold text-on-primary lg:hidden">GL</span>
                    <div class="min-w-0">
                        <h1 class="truncate text-xl font-bold lg:text-[26px]">{{ $title }}</h1>
                        <p class="truncate text-xs text-muted lg:text-[13px]">
                            @if ($subtitle)<span class="hidden lg:inline">{{ $subtitle }} · </span>@endif
                            {{ $sumber }}
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2 lg:gap-3">
                    <a href="{{ route('qr.pindai') }}" wire:navigate class="hidden size-11 place-items-center rounded-[10px] border border-line lg:grid" aria-label="Pindai QR">
                        <x-tabler-qrcode class="size-5" aria-hidden="true" />
                    </a>
                    <x-theme-toggle />
                    <x-menu-akun />
                </div>
            </header>
            <main class="px-4 pb-6 lg:px-7">
                {{ $slot }}

                {{-- Di HP tidak ada sidebar, jadi Panduan dibuka dari sini. --}}
                <p class="mt-4 text-center lg:hidden">
                    <a href="{{ route('panduan') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 text-sm text-muted underline">
                        <x-tabler-book class="size-4" aria-hidden="true" />
                        Panduan
                    </a>
                </p>
            </main>
        </div>
    </div>

    <p
        class="pointer-events-none fixed inset-x-4 bottom-24 z-20 mx-auto w-fit rounded-xl bg-primary px-4 py-2 text-sm text-on-primary shadow-lg lg:bottom-6"
        role="status"
        x-show="pesan"
        x-text="pesan"
        style="display: none"
    ></p>

    <nav aria-label="Menu bawah" class="fixed inset-x-0 bottom-0 z-10 grid grid-cols-5 border-t border-line bg-panel px-1 pb-[env(safe-area-inset-bottom)] lg:hidden">
        @foreach ($bawah as $kunci)
            @if ($kunci === 'qr')
                <div class="flex justify-center">
                    <a
                        href="{{ route('qr.pindai') }}"
                        wire:navigate
                        class="-mt-2.5 grid size-15 place-items-center rounded-full border-4 border-main bg-primary text-on-primary"
                        aria-label="Pindai QR"
                    >
                        <x-tabler-qrcode class="size-6" aria-hidden="true" />
                    </a>
                </div>
            @else
                @php($item = $menu[$kunci])
                @php($aktif = $item['label'] === $title)
                <{{ $item['url'] ? 'a' : 'button' }}
                    @if ($item['url']) href="{{ $item['url'] }}" wire:navigate @else type="button" x-on:click="$dispatch('belum-tersedia', '{{ $item['label'] }}')" @endif
                    @if ($aktif) aria-current="page" @endif
                    @class([
                        'flex min-h-[72px] min-w-0 cursor-pointer flex-col items-center justify-center gap-1.5 text-[11px]',
                        'font-semibold' => $aktif,
                        'text-muted' => ! $aktif,
                    ])
                >
                    <x-dynamic-component :component="'tabler-'.$item['ikon']" class="size-5" aria-hidden="true" />
                    {{ $item['pendek'] }}
                </{{ $item['url'] ? 'a' : 'button' }}>
            @endif
        @endforeach
    </nav>

    @livewireScripts
</body>
</html>
