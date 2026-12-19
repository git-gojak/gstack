@php($kolom = \App\Services\MaintenanceService::KOLOM)

<x-layouts.app title="Maintenance" subtitle="Riwayat perawatan dan perbaikan" sumber="Database contoh">
    @if ($galat)
        <div class="rounded-2xl border border-line bg-panel p-6 text-center" role="alert">
            <x-tabler-alert-circle class="mx-auto size-6 text-bad" aria-hidden="true" />
            <p class="mt-2 font-semibold">Data gagal dimuat</p>
            <p class="mt-1 text-sm text-muted">Coba muat ulang halaman sebentar lagi.</p>
        </div>
    @else
        <section class="min-w-0 rounded-2xl border border-line bg-panel p-4 lg:p-5">
            @if (session('pesan'))
                <p class="mb-3 rounded-[10px] border border-line bg-input p-3 text-sm text-ok" role="status">{{ session('pesan') }}</p>
            @endif

            @auth
                <a href="{{ route('maintenance.catat') }}" wire:navigate class="mb-3 flex min-h-11 items-center justify-center gap-2 rounded-[10px] bg-primary px-4 font-semibold text-on-primary sm:w-fit">
                    <x-tabler-plus class="size-5" aria-hidden="true" />
                    Catat
                </a>
            @endauth

            <form id="cari-maintenance" method="GET" action="{{ route('maintenance') }}" role="search" x-data class="flex flex-wrap items-center gap-2">
                <label for="q" class="sr-only">Cari riwayat maintenance</label>
                <input id="q" name="q" type="search" value="{{ $cari }}" maxlength="100" placeholder="Cari perangkat, serial, kegiatan, teknisi..." class="min-h-11 min-w-0 flex-1 basis-40 rounded-[10px] border border-line bg-input px-3 text-base text-ink">
                @if ($urut)
                    <input type="hidden" name="urut" value="{{ $urut }}">
                    <input type="hidden" name="arah" value="{{ $arah }}">
                @endif
                <button type="submit" class="grid size-11 cursor-pointer place-items-center rounded-[10px] bg-primary text-on-primary" aria-label="Cari">
                    <x-tabler-search class="size-5" aria-hidden="true" />
                </button>
                <a href="{{ request()->fullUrl() }}" class="grid size-11 place-items-center rounded-[10px] border border-line" aria-label="Muat ulang data">
                    <x-tabler-refresh class="size-5" aria-hidden="true" />
                </a>
            </form>

            <p class="mt-3 mb-3 text-xs text-muted">
                Total {{ $total }} · {{ $perawatan }} perawatan · {{ $perbaikan }} perbaikan · Diperbarui {{ $diperbarui }}
                @unless ($admin)
                    <span class="mt-1 block">Nama dan serial disamarkan. Masuk sebagai Admin untuk data lengkap.</span>
                @endunless
            </p>

            @if ($baris->isEmpty())
                <x-empty-state>
                    {{ $cari === '' ? 'Belum ada riwayat maintenance.' : 'Tidak ada riwayat yang cocok dengan pencarian.' }}
                </x-empty-state>
            @else
                <x-table class="min-w-[880px]">
                    <x-slot:head>
                        <tr>
                            <th scope="col" class="p-2 font-semibold">No.</th>
                            @foreach ($kolom as $kunci => $judul)
                                @php($aktif = $urut === $kunci)
                                {{-- Urutan bergantian: naik, turun, lalu kembali ke terbaru. --}}
                                @php($tujuan = array_filter([
                                    'q' => $cari,
                                    'per' => $per === '10' ? null : $per,
                                    'urut' => $aktif && $arah === 'turun' ? null : $kunci,
                                    'arah' => ! $aktif ? 'naik' : ($arah === 'naik' ? 'turun' : null),
                                ]))
                                <th scope="col" class="font-semibold" @if ($aktif) aria-sort="{{ $arah === 'naik' ? 'ascending' : 'descending' }}" @endif>
                                    <a href="{{ route('maintenance', $tujuan) }}" wire:navigate @class(['flex min-h-11 items-center gap-1 p-2 whitespace-nowrap', 'text-ink' => $aktif])>
                                        {{ $judul }}
                                        <span aria-hidden="true">{{ ! $aktif ? '↕' : ($arah === 'naik' ? '↑' : '↓') }}</span>
                                    </a>
                                </th>
                            @endforeach
                        </tr>
                    </x-slot:head>

                    @foreach ($baris as $item)
                        <tr class="border-b border-line align-top">
                            <td class="p-2 text-muted">{{ $baris->firstItem() + $loop->index }}</td>
                            <td class="p-2 whitespace-nowrap">{{ $item->tanggal ? \Carbon\CarbonImmutable::parse($item->tanggal)->locale('id')->translatedFormat('j M Y') : '-' }}</td>
                            <td class="p-2 capitalize">{{ $item->jenis_aset ?: '-' }}</td>
                            <td class="p-2 font-semibold">{{ $item->nama_aset ?: '-' }}</td>
                            <td class="p-2 whitespace-nowrap">{{ $item->serial ?: '-' }}</td>
                            <td class="p-2">{{ $item->kegiatan ?: '-' }}</td>
                            <td class="min-w-48 p-2">{{ $item->keterangan ?: '-' }}</td>
                            <td @class([
                                'p-2 whitespace-nowrap',
                                'text-ok' => $item->kondisi === 'Baik',
                                'text-warn' => $item->kondisi === 'Perlu Perhatian',
                                'text-bad' => $item->kondisi === 'Rusak',
                            ])>{{ $item->kondisi ?: '-' }}</td>
                            <td class="p-2">{{ $item->teknisi ?: '-' }}</td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                    <span>Menampilkan {{ $baris->firstItem() }}–{{ $baris->lastItem() }} dari {{ $baris->total() }}</span>
                    <span class="ml-auto flex items-center gap-2">
                        {{-- Ikut terkirim bersama pencarian lewat atribut form. --}}
                        <label for="per">Baris</label>
                        <select id="per" name="per" form="cari-maintenance" x-data x-on:change="$el.form.submit()" class="min-h-11 rounded-[10px] border border-line bg-input px-2 text-base text-ink">
                            @foreach (\App\Services\MaintenanceService::PER_HALAMAN as $pilihan)
                                <option value="{{ $pilihan }}" @selected($per === $pilihan)>{{ $pilihan }}</option>
                            @endforeach
                        </select>
                        @foreach ([['url' => $baris->previousPageUrl(), 'ikon' => 'chevron-left', 'label' => 'Halaman sebelumnya'], ['url' => $baris->nextPageUrl(), 'ikon' => 'chevron-right', 'label' => 'Halaman berikutnya']] as $tombol)
                            @if ($tombol['url'])
                                <a href="{{ $tombol['url'] }}" class="grid size-11 place-items-center rounded-[10px] border border-line" aria-label="{{ $tombol['label'] }}">
                                    <x-dynamic-component :component="'tabler-'.$tombol['ikon']" class="size-4" aria-hidden="true" />
                                </a>
                            @else
                                <span class="grid size-11 place-items-center rounded-[10px] border border-line opacity-40" aria-hidden="true">
                                    <x-dynamic-component :component="'tabler-'.$tombol['ikon']" class="size-4" />
                                </span>
                            @endif
                        @endforeach
                    </span>
                </div>
            @endif
        </section>
    @endif
</x-layouts.app>
