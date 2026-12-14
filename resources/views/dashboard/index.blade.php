<x-layouts.app title="Dashboard" :subtitle="$tanggal">
    <div class="grid grid-cols-2 gap-2.5 lg:grid-cols-4 lg:gap-3.5">
        @foreach ($ringkasan as $kartu)
            <x-stat-card
                :label="$kartu['label']"
                :judul="$kartu['judul']"
                :ikon="$kartu['ikon']"
                :warna="$kartu['warna']"
                :nilai="$kartu['nilai']"
                :rincian="$kartu['rincian']"
            />
        @endforeach
    </div>

    <div class="mt-3 grid grid-cols-1 gap-3 lg:mt-5 lg:grid-cols-2 lg:gap-3.5">
        <x-card title="Monitoring Jadwal" subtitle="Jadwal perawatan terdekat" class="lg:order-2">
            <div class="grid grid-cols-3 gap-2.5">
                @foreach ($ringkasanJadwal as $kotak)
                    <div class="rounded-xl bg-input p-3">
                        <p class="text-[22px] leading-tight font-bold {{ $kotak['warna'] }}">{{ $kotak['nilai'] }}</p>
                        <p class="mt-1 text-xs text-muted">{{ $kotak['label'] }}</p>
                    </div>
                @endforeach
            </div>
            <ul class="mt-3">
                @foreach ($jadwal as $baris)
                    <li class="flex min-h-[58px] items-center justify-between gap-3 border-b border-line py-2">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold break-words">{{ $baris['nama'] }}</p>
                            <p class="text-xs {{ $baris['warna'] }}">{{ $baris['keterangan'] }}</p>
                        </div>
                        <span class="shrink-0 text-[13px] text-muted">{{ $baris['tanggal'] }}</span>
                    </li>
                @endforeach
            </ul>
        </x-card>

        <x-card title="Monitoring Perangkat" subtitle="Komputer dan printer per unit" class="lg:order-1">
            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                @foreach ($unit as $item)
                    <div class="rounded-xl bg-input p-3.5">
                        <p class="font-bold">{{ $item['nama'] }}</p>
                        <div class="mt-2 flex gap-4 text-sm text-muted">
                            <span class="flex items-center gap-1.5">
                                <x-tabler-device-desktop class="size-4" aria-hidden="true" />
                                <span class="sr-only">Komputer:</span>{{ $item['komputer'] }}
                            </span>
                            <span class="flex items-center gap-1.5">
                                <x-tabler-printer class="size-4" aria-hidden="true" />
                                <span class="sr-only">Printer:</span>{{ $item['printer'] }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card title="Aktivitas Terbaru" subtitle="Perawatan dan perbaikan" class="lg:order-3">
            <ul>
                @foreach ($aktivitas as $baris)
                    <li class="flex min-h-[60px] items-center justify-between gap-3 border-b border-line py-2">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold break-words">{{ $baris['nama'] }}</p>
                            <p class="text-xs break-words text-muted">{{ $baris['keterangan'] }}</p>
                        </div>
                        <div class="shrink-0 text-right text-xs">
                            <p class="font-semibold {{ $baris['warna'] }}">{{ $baris['kondisi'] }}</p>
                            <p class="mt-0.5 text-muted">{{ $baris['tanggal'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-card>

        <x-card title="Kondisi Perangkat" subtitle="Dari catatan terakhir tiap perangkat" class="lg:order-4">
            <table class="w-full text-sm">
                <thead class="text-xs text-muted">
                    <tr class="border-b border-line">
                        <th class="px-1.5 py-2.5 text-left font-semibold">Kondisi</th>
                        <th class="px-1.5 py-2.5 text-right font-semibold">Komputer</th>
                        <th class="px-1.5 py-2.5 text-right font-semibold">Printer</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($kondisi as $baris)
                        <tr class="border-b border-line last:border-0">
                            <td class="px-1.5 py-2.5">
                                <span class="mr-2 inline-block size-2 rounded-full {{ $baris['titik'] }}" aria-hidden="true"></span>{{ $baris['nama'] }}
                            </td>
                            <td class="px-1.5 py-2.5 text-right">{{ $baris['komputer'] }}</td>
                            <td class="px-1.5 py-2.5 text-right">{{ $baris['printer'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>
    </div>
</x-layouts.app>
