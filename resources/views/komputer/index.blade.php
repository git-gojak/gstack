@php($kolom = \App\Services\KomputerService::KOLOM)
@php($waktu = function ($nilai) {
    try {
        return $nilai ? \Carbon\CarbonImmutable::parse($nilai)->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i') : '-';
    } catch (\Throwable) {
        return (string) $nilai;
    }
})

<x-layouts.app title="Komputer" subtitle="Inventaris komputer" sumber="Database contoh">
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

            <a href="{{ route('evaluasi.komputer') }}" wire:navigate class="mb-3 flex min-h-11 w-fit items-center justify-center gap-2 rounded-[10px] border border-line px-4 font-semibold">
                <x-tabler-list-check class="size-5" aria-hidden="true" />
                Evaluasi Komputer
            </a>

            @auth
                <form id="form-qr-komputer" method="POST" action="{{ route('qr.cetak') }}" target="_blank" class="contents">
                    @csrf
                    <input type="hidden" name="jenis" value="komputer">
                </form>
                <div class="mb-3 flex flex-wrap gap-2">
                    <a href="{{ route('komputer.tambah') }}" wire:navigate class="flex min-h-11 items-center justify-center gap-2 rounded-[10px] bg-primary px-4 font-semibold text-on-primary">
                        <x-tabler-plus class="size-5" aria-hidden="true" />
                        Tambah
                    </a>
                    <button type="submit" form="form-qr-komputer" x-data x-on:click="if (! document.querySelector('[form=form-qr-komputer][type=checkbox]:checked')) { $event.preventDefault(); alert('Pilih minimal satu komputer untuk dicetak QR-nya.') }" class="flex min-h-11 items-center justify-center gap-2 rounded-[10px] border border-line px-4 font-semibold">
                        <x-tabler-qrcode class="size-5" aria-hidden="true" />
                        Cetak QR
                    </button>
                    <a href="{{ route('hardware-scan.index') }}" wire:navigate class="flex min-h-11 items-center justify-center gap-2 rounded-[10px] border border-line px-4 font-semibold">
                        <x-tabler-scan class="size-5" aria-hidden="true" />
                        Scan Perangkat
                    </a>
                </div>
            @endauth

            <form id="cari-komputer" method="GET" action="{{ route('komputer') }}" role="search" x-data class="flex flex-wrap items-center gap-2">
                <label for="q" class="sr-only">Cari komputer</label>
                <input id="q" name="q" type="search" value="{{ $cari }}" maxlength="100" placeholder="Cari nama, merek, model, serial, pengguna..." class="min-h-11 min-w-0 flex-1 basis-40 rounded-[10px] border border-line bg-input px-3 text-base text-ink">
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
                Total {{ $total }} komputer aktif · Diperbarui {{ $diperbarui }}
                @if ($admin)
                    <span class="mt-1 block">
                        <a href="{{ route('komputer', array_filter(['q' => $cari, 'urut' => $urut, 'arah' => $urut ? $arah : null, 'per' => $per === '10' ? null : $per, 'arsip' => $denganArsip ? null : '1'])) }}" wire:navigate class="underline">
                            {{ $denganArsip ? 'Sembunyikan arsip' : 'Tampilkan arsip' }}
                        </a>
                        ({{ $arsip }} diarsipkan)
                    </span>
                @else
                    <span class="mt-1 block">Nama, serial, dan pengguna disamarkan. Masuk sebagai Admin untuk data lengkap.</span>
                @endif
            </p>

            @if ($baris->isEmpty())
                <x-empty-state>
                    {{ $cari === '' ? 'Belum ada data komputer.' : 'Tidak ada komputer yang cocok dengan pencarian.' }}
                </x-empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="border-b border-line text-xs text-muted">
                            <tr>
                                @if ($admin)
                                    <th scope="col" class="p-2 font-semibold">
                                        <input type="checkbox" class="size-5" aria-label="Pilih semua komputer di halaman ini" x-data x-on:change="$el.closest('table').querySelectorAll('[data-qr-cb]').forEach(c => c.checked = $el.checked)">
                                    </th>
                                @endif
                                <th scope="col" class="p-2 font-semibold">No.</th>
                                @foreach ($kolom as $kunci => $judul)
                                    @php($aktif = $urut === $kunci)
                                    {{-- Urutan bergantian: naik, turun, lalu kembali ke nama. --}}
                                    @php($tujuan = array_filter([
                                        'q' => $cari,
                                        'per' => $per === '10' ? null : $per,
                                        'arsip' => $denganArsip ? '1' : null,
                                        'urut' => $aktif && $arah === 'turun' ? null : $kunci,
                                        'arah' => ! $aktif ? 'naik' : ($arah === 'naik' ? 'turun' : null),
                                    ]))
                                    <th scope="col" class="font-semibold" @if ($aktif) aria-sort="{{ $arah === 'naik' ? 'ascending' : 'descending' }}" @endif>
                                        <a href="{{ route('komputer', $tujuan) }}" wire:navigate @class(['flex min-h-11 items-center gap-1 p-2 whitespace-nowrap', 'text-ink' => $aktif])>
                                            {{ $judul }}
                                            <span aria-hidden="true">{{ ! $aktif ? '↕' : ($arah === 'naik' ? '↑' : '↓') }}</span>
                                        </a>
                                    </th>
                                @endforeach
                                <th scope="col" class="p-2 font-semibold">Detail</th>
                                @if ($admin)
                                    <th scope="col" class="p-2 font-semibold">Aksi</th>
                                @endif
                            </tr>
                        </thead>

                        @foreach ($baris as $item)
                            <tbody x-data="{ buka: false }" class="border-b border-line align-top">
                                <tr>
                                    @if ($admin)
                                        <td class="p-2">
                                            @if (strtolower((string) $item->status) !== 'arsip')
                                                <input type="checkbox" class="size-5" name="id[]" value="{{ $item->id }}" form="form-qr-komputer" data-qr-cb aria-label="Pilih {{ $item->komputer }} untuk cetak QR">
                                            @endif
                                        </td>
                                    @endif
                                    <td class="p-2 text-muted">{{ $baris->firstItem() + $loop->index }}</td>
                                    <td class="p-2 font-semibold">
                                        {{ $item->komputer ?: '-' }}
                                        @if (strtolower((string) $item->status) === 'arsip')
                                            <span class="ml-1 rounded-md border border-line px-1.5 py-0.5 text-xs font-normal text-muted">Arsip</span>
                                        @endif
                                    </td>
                                    <td class="p-2">{{ $item->merek ?: '-' }}</td>
                                    <td class="p-2">{{ $item->model ?: '-' }}</td>
                                    <td class="p-2 whitespace-nowrap">{{ $item->serial ?: '-' }}</td>
                                    <td class="p-2">{{ $item->pengguna ?: '-' }}</td>
                                    <td class="p-2">{{ $item->tahun ?: '-' }}</td>
                                    <td class="p-2">
                                        <button type="button" class="grid size-11 cursor-pointer place-items-center rounded-[10px] border border-line" x-on:click="buka = ! buka" x-bind:aria-expanded="buka" aria-label="Detail {{ $item->komputer }}">
                                            <x-tabler-chevron-right class="size-4" aria-hidden="true" x-bind:class="buka && 'rotate-90'" />
                                        </button>
                                    </td>
                                    @if ($admin)
                                        <td class="p-2">
                                            <span class="flex gap-1">
                                                @if (strtolower((string) $item->status) === 'arsip')
                                                    <form method="POST" action="{{ route('komputer.aktifkan', $item->id) }}" x-data x-on:submit="if (! confirm(@js('Aktifkan lagi '.$item->komputer.'?'))) $event.preventDefault()">
                                                        @csrf
                                                        <button type="submit" class="grid size-11 cursor-pointer place-items-center rounded-[10px] border border-line" aria-label="Aktifkan lagi {{ $item->komputer }}" title="Aktifkan lagi">
                                                            <x-tabler-archive-off class="size-4" aria-hidden="true" />
                                                        </button>
                                                    </form>
                                                @else
                                                    <a href="{{ route('komputer.ubah', $item->id) }}" wire:navigate class="grid size-11 place-items-center rounded-[10px] border border-line" aria-label="Ubah {{ $item->komputer }}" title="Ubah">
                                                        <x-tabler-pencil class="size-4" aria-hidden="true" />
                                                    </a>
                                                    <form method="POST" action="{{ route('komputer.arsip', $item->id) }}" x-data x-on:submit="if (! confirm(@js('Arsipkan '.$item->komputer.'?'))) $event.preventDefault()">
                                                        @csrf
                                                        <button type="submit" class="grid size-11 cursor-pointer place-items-center rounded-[10px] border border-line" aria-label="Arsipkan {{ $item->komputer }}" title="Arsipkan">
                                                            <x-tabler-archive class="size-4" aria-hidden="true" />
                                                        </button>
                                                    </form>
                                                @endif
                                            </span>
                                        </td>
                                    @endif
                                </tr>
                                <tr x-show="buka" style="display: none">
                                    @if ($admin)
                                        <td></td>
                                    @endif
                                    <td></td>
                                    <td colspan="{{ $admin ? 8 : 7 }}" class="pb-3">
                                        <dl class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2 lg:grid-cols-3">
                                            @foreach (['CPU' => $item->cpu, 'Core' => $item->core, 'Thread' => $item->thread, 'RAM' => $item->ram, 'Storage' => $item->storage, 'GPU' => $item->gpu, 'OS' => $item->os, 'Scan terakhir' => $waktu($item->scan_terakhir), 'Perubahan' => $item->perubahan, 'Status' => $item->status] as $nama => $isi)
                                                <div class="min-w-0">
                                                    <dt class="text-xs text-muted">{{ $nama }}</dt>
                                                    <dd class="break-words">{{ is_scalar($isi) && (string) $isi !== '' ? $isi : '-' }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    </td>
                                </tr>
                            </tbody>
                        @endforeach
                    </table>
                </div>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                    <span>Menampilkan {{ $baris->firstItem() }}–{{ $baris->lastItem() }} dari {{ $baris->total() }}</span>
                    <span class="ml-auto flex items-center gap-2">
                        <label for="per">Baris</label>
                        <select id="per" name="per" form="cari-komputer" x-data x-on:change="$el.form.submit()" class="min-h-11 rounded-[10px] border border-line bg-input px-2 text-base text-ink">
                            @foreach (\App\Services\KomputerService::PER_HALAMAN as $pilihan)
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
