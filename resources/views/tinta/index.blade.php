@php($rupiah = fn ($n) => \App\Services\InkRequestService::rupiah($n))

<x-layouts.app title="Pengajuan Tinta" subtitle="Kebutuhan dan rencana pembelian tinta" sumber="Database">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-line bg-panel p-4 lg:p-5">
            <div class="min-w-0">
                <p class="text-sm text-muted">{{ $printer_terhitung }} dari {{ $printer_aktif }} printer aktif terhitung · {{ $total_botol }} botol · {{ $rupiah($total_biaya) }}</p>
            </div>
            <a href="{{ route('tinta.pdf') }}" class="flex min-h-11 items-center justify-center gap-2 rounded-[10px] bg-primary px-4 font-semibold text-on-primary">
                <x-tabler-file-type-pdf class="size-5" aria-hidden="true" />
                Unduh PDF
            </a>
        </div>

        <section class="min-w-0 rounded-2xl border border-line bg-panel p-4 lg:p-5">
            <h2 class="text-sm font-semibold">Rincian per Unit</h2>
            @if (empty($rincian))
                <x-empty-state>Belum ada printer aktif yang bisa dihitung.</x-empty-state>
            @else
                <x-table class="mt-3">
                    <x-slot:head>
                        <tr>
                            <th class="py-2 pr-2">Unit</th>
                            <th class="px-2">Tipe</th>
                            <th class="px-2 text-center">Printer</th>
                            @foreach (\App\Services\InkRequestService::WARNA as $warna)
                                <th class="px-2 text-center">{{ $warna }}</th>
                            @endforeach
                            <th class="px-2 text-center">Botol</th>
                            <th class="py-2 pl-2 text-right">Biaya</th>
                        </tr>
                    </x-slot:head>
                    @foreach ($rincian as $baris)
                        <tr class="border-b border-line last:border-0">
                            <td class="py-2 pr-2">{{ $baris['unit'] }}</td>
                            <td class="px-2">{{ $baris['tipe'] }}</td>
                            <td class="px-2 text-center">{{ $baris['printer'] }}</td>
                            @foreach (\App\Services\InkRequestService::WARNA as $warna)
                                <td class="px-2 text-center">{{ $baris['jumlah'][$warna] }}</td>
                            @endforeach
                            <td class="px-2 text-center font-semibold">{{ $baris['botol'] }}</td>
                            <td class="py-2 pl-2 text-right">{{ $rupiah($baris['biaya']) }}</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </section>

        <section class="min-w-0 rounded-2xl border border-line bg-panel p-4 lg:p-5">
            <h2 class="text-sm font-semibold">Rekap per Tipe</h2>
            <x-table class="mt-3">
                <x-slot:head>
                    <tr>
                        <th class="py-2 pr-2">Tipe</th>
                        <th class="px-2 text-center">Printer</th>
                        @foreach (\App\Services\InkRequestService::WARNA as $warna)
                            <th class="px-2 text-center">{{ $warna }}</th>
                        @endforeach
                        <th class="px-2 text-center">Botol</th>
                        <th class="py-2 pl-2 text-right">Biaya</th>
                    </tr>
                </x-slot:head>
                @forelse ($rekap as $item)
                    <tr class="border-b border-line last:border-0">
                        <td class="py-2 pr-2">{{ $item['tipe'] }}</td>
                        <td class="px-2 text-center">{{ $item['printer'] }}</td>
                        @foreach (\App\Services\InkRequestService::WARNA as $warna)
                            <td class="px-2 text-center">{{ $item['jumlah'][$warna] }}</td>
                        @endforeach
                        <td class="px-2 text-center font-semibold">{{ $item['botol'] }}</td>
                        <td class="py-2 pl-2 text-right">{{ $rupiah($item['biaya']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-3 text-center text-muted">Belum ada data.</td></tr>
                @endforelse
            </x-table>
        </section>

        <section class="min-w-0 rounded-2xl border border-line bg-panel p-4 lg:p-5">
            <h2 class="text-sm font-semibold">Rencana Pembelian 4 Tahap</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($tahap as $t)
                    <div class="rounded-[10px] border border-line p-3">
                        <p class="text-sm font-semibold">{{ $t['nama'] }}</p>
                        <p class="mt-1 text-lg font-bold">{{ $rupiah($t['biaya']) }}</p>
                        <p class="text-xs text-muted">{{ number_format($t['persen'], 2, ',', '.') }}% dari total</p>
                        @foreach ($t['rincian'] as $item)
                            <p class="mt-2 text-xs text-muted">{{ $item['tipe'] }}: {{ implode(' · ', array_map(fn ($w) => $w.' '.$item['jumlah'][$w], \App\Services\InkRequestService::WARNA)) }}</p>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>

        @if (! empty($tidak_terhitung))
            <section class="min-w-0 rounded-2xl border border-line bg-panel p-4 lg:p-5">
                <h2 class="text-sm font-semibold">Printer Tidak Terhitung</h2>
                <x-table class="mt-3">
                    <x-slot:head>
                        <tr>
                            <th class="py-2 pr-2">Unit</th>
                            <th class="px-2">Serial</th>
                            <th class="px-2">Jenis Tinta</th>
                            <th class="py-2 pl-2">Alasan</th>
                        </tr>
                    </x-slot:head>
                    @foreach ($tidak_terhitung as $item)
                        <tr class="border-b border-line last:border-0">
                            <td class="py-2 pr-2">{{ $item['unit'] }}</td>
                            <td class="px-2">{{ $item['serial'] }}</td>
                            <td class="px-2">{{ $item['tinta'] }}</td>
                            <td class="py-2 pl-2 text-bad">{{ $item['alasan'] }}</td>
                        </tr>
                    @endforeach
                </x-table>
            </section>
        @endif
    </div>
</x-layouts.app>
