@php($sekarang = \Carbon\CarbonImmutable::now('Asia/Jakarta'))

<x-layouts.app title="Pindai QR" subtitle="Hasil pindai QR" sumber="Database">
    <div class="mx-auto max-w-xl rounded-2xl border border-line bg-panel p-4 lg:p-5">
        @if ($hasil === null)
            <x-empty-state>
                Perangkat tidak ditemukan dalam inventaris. Pastikan QR belum rusak, lalu coba lagi.
            </x-empty-state>

            <a href="{{ route('qr.pindai') }}" wire:navigate class="mt-4 flex min-h-11 items-center justify-center gap-2 rounded-[10px] bg-primary px-4 font-semibold text-on-primary">
                <x-tabler-qrcode class="size-5" aria-hidden="true" />
                Pindai Lagi
            </a>
        @else
            @php($data = $hasil['data'])
            @php($isKomputer = $hasil['jenis'] === 'komputer')

            <h2 class="text-lg font-bold break-words">
                {{ $isKomputer ? ($data->komputer ?: '-') : 'Printer '.($data->unit ?: '-') }}
                @if ($hasil['arsip'])
                    <span class="ml-1 rounded-md border border-line px-1.5 py-0.5 text-xs font-normal text-muted">Arsip</span>
                @endif
            </h2>
            <p class="mt-1 text-sm text-muted">{{ $isKomputer ? 'Komputer' : 'Printer' }} · Serial {{ $data->serial ?: '-' }}</p>

            @unless ($admin)
                <p class="mt-2 text-xs text-muted">Nama dan serial disamarkan. Masuk sebagai Admin untuk data lengkap.</p>
            @endunless

            <dl class="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                @if ($isKomputer)
                    @foreach (['Merek' => $data->merek, 'Model' => $data->model, 'Pengguna' => $data->pengguna, 'Tahun' => $data->tahun, 'CPU' => $data->cpu, 'Core' => $data->core, 'Thread' => $data->thread, 'RAM' => $data->ram, 'Storage' => $data->storage, 'GPU' => $data->gpu, 'OS' => $data->os, 'Status' => $data->status] as $nama => $isi)
                        <div class="min-w-0">
                            <dt class="text-xs text-muted">{{ $nama }}</dt>
                            <dd class="break-words">{{ is_scalar($isi) && (string) $isi !== '' ? $isi : '-' }}</dd>
                        </div>
                    @endforeach
                @else
                    @foreach (['Merek' => $data->merek, 'Model' => $data->model, 'Jenis Tinta' => $data->tinta, 'Tanggal FTP' => $data->ftp ? \Carbon\CarbonImmutable::parse($data->ftp)->locale('id')->translatedFormat('j M Y') : null, 'Masa Pakai' => \App\Services\PrinterService::masaPakai($data->ftp, $sekarang), 'Status' => $data->status] as $nama => $isi)
                        <div class="min-w-0">
                            <dt class="text-xs text-muted">{{ $nama }}</dt>
                            <dd class="break-words">{{ is_scalar($isi) && (string) $isi !== '' ? $isi : '-' }}</dd>
                        </div>
                    @endforeach
                @endif
            </dl>

            <section class="mt-5">
                <h3 class="text-sm font-semibold">Riwayat Maintenance</h3>
                @if ($hasil['riwayat']->isEmpty())
                    <p class="mt-2 text-sm text-muted">Belum ada riwayat maintenance.</p>
                @else
                    <ul class="mt-2 flex flex-col gap-2">
                        @foreach ($hasil['riwayat'] as $item)
                            <li class="rounded-[10px] border border-line p-3 text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold">{{ $item->kegiatan }}</span>
                                    <span class="text-xs whitespace-nowrap text-muted">{{ \Carbon\CarbonImmutable::parse($item->tanggal)->locale('id')->translatedFormat('j M Y') }}</span>
                                </div>
                                <p @class(['mt-1', 'text-ok' => $item->kondisi === 'Baik', 'text-warn' => $item->kondisi === 'Perlu Perhatian', 'text-bad' => $item->kondisi === 'Rusak'])>{{ $item->kondisi }}</p>
                                <p class="mt-1 break-words text-muted">{{ $item->keterangan ?: '-' }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <div class="mt-5 flex flex-col gap-2">
                @if ($admin && ! $hasil['arsip'])
                    <a href="{{ route('maintenance.catat', ['pilih' => $hasil['jenis'].':'.$hasil['id']]) }}" class="flex min-h-11 items-center justify-center gap-2 rounded-[10px] bg-primary px-4 font-semibold text-on-primary">
                        <x-tabler-plus class="size-5" aria-hidden="true" />
                        Catat Maintenance
                    </a>
                @endif
                <a href="{{ route('qr.pindai') }}" class="flex min-h-11 items-center justify-center gap-2 rounded-[10px] border border-line px-4 font-semibold">
                    <x-tabler-qrcode class="size-5" aria-hidden="true" />
                    Pindai Lagi
                </a>
            </div>
        @endif
    </div>
</x-layouts.app>
