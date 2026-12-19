@php($kolom = \App\Services\PrinterService::KOLOM)
<x-layouts.app title="Printer" subtitle="Inventaris printer" sumber="Database contoh">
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

            <a href="{{ route('evaluasi.printer') }}" wire:navigate class="mb-3 flex min-h-11 w-fit items-center justify-center gap-2 rounded-[10px] border border-line px-4 font-semibold">
                <x-tabler-list-check class="size-5" aria-hidden="true" />
                Evaluasi Printer
            </a>

            @auth
                <form id="form-qr-printer" method="POST" action="{{ route('qr.cetak') }}" target="_blank" class="contents">
                    @csrf
                    <input type="hidden" name="jenis" value="printer">
                </form>
                <div class="mb-3 flex flex-wrap gap-2">
                    <a href="{{ route('printer.tambah') }}" wire:navigate class="flex min-h-11 items-center justify-center gap-2 rounded-[10px] bg-primary px-4 font-semibold text-on-primary">
                        <x-tabler-plus class="size-5" aria-hidden="true" />
                        Tambah
                    </a>
                    <button type="submit" form="form-qr-printer" x-data x-on:click="if (! document.querySelector('[form=form-qr-printer][type=checkbox]:checked')) { $event.preventDefault(); alert('Pilih minimal satu printer untuk dicetak QR-nya.') }" class="flex min-h-11 items-center justify-center gap-2 rounded-[10px] border border-line px-4 font-semibold">
                        <x-tabler-qrcode class="size-5" aria-hidden="true" />
                        Cetak QR
                    </button>
                    <a href="{{ route('tinta.index') }}" wire:navigate class="flex min-h-11 items-center justify-center gap-2 rounded-[10px] border border-line px-4 font-semibold">
                        <x-tabler-droplet class="size-5" aria-hidden="true" />
                        Pengajuan Tinta
                    </a>
                </div>
            @endauth

            <form id="cari-printer" method="GET" action="{{ route('printer') }}" role="search" x-data class="flex flex-wrap items-center gap-2">
                <label for="q" class="sr-only">Cari printer</label>
                <input id="q" name="q" type="search" value="{{ $cari }}" maxlength="100" placeholder="Cari serial, unit, merek, model, tinta..." class="min-h-11 min-w-0 flex-1 basis-40 rounded-[10px] border border-line bg-input px-3 text-base text-ink">
                @if ($urut)
                    <input type="hidden" name="urut" value="{{ $urut }}">
                    <input type="hidden" name="arah" value="{{ $arah }}">
                @endif
                @if ($denganArsip)
                    <input type="hidden" name="arsip" value="1">
                @endif
                <button type="submit" class="grid size-11 cursor-pointer place-items-center rounded-[10px] bg-primary text-on-primary" aria-label="Cari">
                    <x-tabler-search class="size-5" aria-hidden="true" />
                </button>
                <a href="{{ request()->fullUrl() }}" class="grid size-11 place-items-center rounded-[10px] border border-line" aria-label="Muat ulang data">
                    <x-tabler-refresh class="size-5" aria-hidden="true" />
                </a>
            </form>

            <p class="mt-3 mb-3 text-xs text-muted">
                Total {{ $total }} printer aktif · Diperbarui {{ $diperbarui }}
                @if ($admin)
                    <span class="mt-1 block">
                        <a href="{{ route('printer', array_filter(['q' => $cari, 'urut' => $urut, 'arah' => $urut ? $arah : null, 'per' => $per === '10' ? null : $per, 'arsip' => $denganArsip ? null : '1'])) }}" wire:navigate class="underline">
                            {{ $denganArsip ? 'Sembunyikan arsip' : 'Tampilkan arsip' }}
                        </a>
                        ({{ $arsip }} diarsipkan)
                    </span>
                @else
                    <span class="mt-1 block">Serial disamarkan. Masuk sebagai Admin untuk data lengkap.</span>
                @endif
            </p>

            @if ($baris->isEmpty())
                <x-empty-state>
                    {{ $cari === '' ? 'Belum ada data printer.' : 'Tidak ada printer yang cocok dengan pencarian.' }}
                </x-empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[860px] text-left text-sm">
                        <thead class="border-b border-line text-xs text-muted">
                            <tr>
                                @if ($admin)
                                    <th scope="col" class="p-2 font-semibold">
                                        <input type="checkbox" class="size-5" aria-label="Pilih semua printer di halaman ini" x-data x-on:change="$el.closest('table').querySelectorAll('[data-qr-cb]').forEach(c => c.checked = $el.checked)">
                                    </th>
                                @endif
                                <th scope="col" class="p-2 font-semibold">No.</th>
                                @foreach ($kolom as $kunci => $judul)
                                    @php($aktif = $urut === $kunci)
                                    {{-- Urutan bergantian: naik, turun, lalu kembali ke unit. --}}
                                    @php($tujuan = array_filter([
                                        'q' => $cari,
                                        'per' => $per === '10' ? null : $per,
                                        'arsip' => $denganArsip ? '1' : null,
                                        'urut' => $aktif && $arah === 'turun' ? null : $kunci,
                                        'arah' => ! $aktif ? 'naik' : ($arah === 'naik' ? 'turun' : null),
                                    ]))
                                    <th scope="col" class="font-semibold" @if ($aktif) aria-sort="{{ $arah === 'naik' ? 'ascending' : 'descending' }}" @endif>
                                        <a href="{{ route('printer', $tujuan) }}" wire:navigate @class(['flex min-h-11 items-center gap-1 p-2 whitespace-nowrap', 'text-ink' => $aktif])>
                                            {{ $judul }}
                                            <span aria-hidden="true">{{ ! $aktif ? '↕' : ($arah === 'naik' ? '↑' : '↓') }}</span>
                                        </a>
                                    </th>
                                @endforeach
                                @if ($admin)
                                    <th scope="col" class="p-2 font-semibold">Aksi</th>
                                @endif
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($baris as $item)
                                <tr class="border-b border-line align-top">
                                    @if ($admin)
                                        <td class="p-2">
                                            @if (strtolower((string) $item->status) !== 'arsip')
                                                <input type="checkbox" class="size-5" name="id[]" value="{{ $item->id }}" form="form-qr-printer" data-qr-cb aria-label="Pilih printer {{ $item->unit }} untuk cetak QR">
                                            @endif
                                        </td>
                                    @endif
                                    <td class="p-2 text-muted">{{ $baris->firstItem() + $loop->index }}</td>
                                    <td class="p-2 whitespace-nowrap">
                                        {{ $item->serial ?: '-' }}
                                        @if (strtolower((string) $item->status) === 'arsip')
                                            <span class="ml-1 rounded-md border border-line px-1.5 py-0.5 text-xs text-muted">Arsip</span>
                                        @endif
                                    </td>
                                    <td class="p-2 font-semibold">{{ $item->unit ?: '-' }}</td>
                                    <td class="p-2">{{ $item->merek ?: '-' }}</td>
                                    <td class="p-2">{{ $item->model ?: '-' }}</td>
                                    <td class="p-2">{{ $item->tinta ?: '-' }}</td>
                                    <td class="p-2 whitespace-nowrap">{{ $item->ftp ? \Carbon\CarbonImmutable::parse($item->ftp)->locale('id')->translatedFormat('j M Y') : '-' }}</td>
                                    <td class="p-2 whitespace-nowrap">{{ \App\Services\PrinterService::masaPakai($item->ftp, $hariIni) }}</td>
                                    @if ($admin)
                                        <td class="p-2">
                                            <span class="flex gap-1">
                                                @if (strtolower((string) $item->status) === 'arsip')
                                                    <form method="POST" action="{{ route('printer.aktifkan', $item->id) }}" x-data x-on:submit="if (! confirm(@js('Aktifkan lagi printer '.$item->serial.'?'))) $event.preventDefault()">
                                                        @csrf
                                                        <button type="submit" class="grid size-11 cursor-pointer place-items-center rounded-[10px] border border-line" aria-label="Aktifkan lagi printer {{ $item->serial }}" title="Aktifkan lagi">
                                                            <x-tabler-archive-off class="size-4" aria-hidden="true" />
                                                        </button>
                                                    </form>
                                                @else
                                                    <a href="{{ route('printer.ubah', $item->id) }}" wire:navigate class="grid size-11 place-items-center rounded-[10px] border border-line" aria-label="Ubah printer {{ $item->serial }}" title="Ubah">
                                                        <x-tabler-pencil class="size-4" aria-hidden="true" />
                                                    </a>
                                                    <form method="POST" action="{{ route('printer.arsip', $item->id) }}" x-data x-on:submit="if (! confirm(@js('Arsipkan printer '.$item->serial.'?'))) $event.preventDefault()">
                                                        @csrf
                                                        <button type="submit" class="grid size-11 cursor-pointer place-items-center rounded-[10px] border border-line" aria-label="Arsipkan printer {{ $item->serial }}" title="Arsipkan">
                                                            <x-tabler-archive class="size-4" aria-hidden="true" />
                                                        </button>
                                                    </form>
                                                @endif
                                            </span>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                    <span>Menampilkan {{ $baris->firstItem() }}–{{ $baris->lastItem() }} dari {{ $baris->total() }}</span>
                    <span class="ml-auto flex items-center gap-2">
                        <label for="per">Baris</label>
                        <select id="per" name="per" form="cari-printer" x-data x-on:change="$el.form.submit()" class="min-h-11 rounded-[10px] border border-line bg-input px-2 text-base text-ink">
                            @foreach (\App\Services\PrinterService::PER_HALAMAN as $pilihan)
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
