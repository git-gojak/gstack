<x-layouts.app title="Dashboard">
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach ([['Komputer', 'device-desktop'], ['Printer', 'printer'], ['Maintenance', 'tool'], ['Kondisi baik', 'circle-check']] as [$label, $icon])
            <div class="rounded-2xl border border-line bg-panel p-4">
                <x-dynamic-component :component="'tabler-'.$icon" class="size-5 text-muted" aria-hidden="true" />
                <p class="mt-3 text-3xl font-bold">&mdash;</p>
                <p class="mt-1 text-sm text-muted">{{ $label }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-3 rounded-2xl border border-line bg-panel p-6 text-center">
        <p class="font-semibold">Belum ada data</p>
        <p class="mt-1 text-sm text-muted">Data perangkat ditampilkan setelah Tahap 1 selesai.</p>
    </div>
</x-layouts.app>
