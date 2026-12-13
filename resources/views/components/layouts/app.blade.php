@props(['title' => 'Dashboard'])

@php
    // Halaman yang belum dibuat ditandai 'url' => null.
    $menu = [
        ['Dashboard', 'layout-dashboard', route('dashboard')],
        ['Komputer', 'device-desktop', null],
        ['Printer', 'printer', null],
        ['Maintenance', 'tool', null],
        ['Panduan', 'book', null],
    ];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · GLaravel</title>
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
</head>
<body class="bg-main font-sans text-ink antialiased">
    <div class="flex min-h-dvh">
        <aside class="hidden w-62 shrink-0 border-r border-line bg-panel px-4 py-5 md:block">
            <div class="mb-6 flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-xl bg-primary font-bold text-on-primary">GL</span>
                <span class="font-semibold">GLaravel</span>
            </div>
            <nav aria-label="Menu utama" class="flex flex-col gap-1">
                @foreach ($menu as [$label, $icon, $url])
                    <a
                        @if ($url) href="{{ $url }}" @else aria-disabled="true" @endif
                        @class([
                            'flex min-h-11 items-center gap-3 rounded-lg px-3',
                            'bg-input font-semibold' => $label === $title,
                            'text-muted' => $label !== $title,
                        ])
                    >
                        <x-dynamic-component :component="'tabler-'.$icon" class="size-5" aria-hidden="true" />
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </aside>

        <div class="min-w-0 flex-1 pb-24 md:pb-0">
            <header class="flex flex-wrap items-center justify-between gap-3 p-4 md:px-7">
                <h1 class="text-2xl font-bold">{{ $title }}</h1>
                <x-theme-toggle />
            </header>
            <main class="px-4 pb-6 md:px-7">
                {{ $slot }}
            </main>
        </div>
    </div>

    <nav aria-label="Menu bawah" class="fixed inset-x-0 bottom-0 flex border-t border-line bg-panel px-1 py-2 md:hidden">
        @foreach (array_slice($menu, 0, 4) as [$label, $icon, $url])
            <a
                @if ($url) href="{{ $url }}" @else aria-disabled="true" @endif
                @class([
                    'flex min-h-12 min-w-0 flex-1 flex-col items-center justify-center gap-1 text-[11px]',
                    'font-semibold' => $label === $title,
                    'text-muted' => $label !== $title,
                ])
            >
                <x-dynamic-component :component="'tabler-'.$icon" class="size-5" aria-hidden="true" />
                {{ $label }}
            </a>
        @endforeach
    </nav>
</body>
</html>
