@php($judul = $jenis === 'komputer' ? 'Komputer' : 'Printer')

<x-layouts.app :title="'Evaluasi '.$judul" subtitle="Layak, Perlu Diperhatikan, atau Perlu Diganti" sumber="Database contoh">
    @if ($galat)
        <div class="rounded-2xl border border-line bg-panel p-6 text-center" role="alert">
            <x-tabler-alert-circle class="mx-auto size-6 text-bad" aria-hidden="true" />
            <p class="mt-2 font-semibold">Data gagal dimuat</p>
            <p class="mt-1 text-sm text-muted">Coba muat ulang halaman sebentar lagi.</p>
        </div>
    @else
        <section class="min-w-0 rounded-2xl border border-line bg-panel p-4 lg:p-5">
            <div class="flex flex-wrap gap-2 text-sm font-semibold">
                <a href="{{ route('evaluasi.komputer') }}" wire:navigate @class(['flex min-h-11 items-center gap-1.5 rounded-[10px] border border-line px-3', 'bg-primary text-on-primary' => $jenis === 'komputer'])>
                    <x-tabler-device-desktop class="size-4" aria-hidden="true" />
                    Komputer
                </a>
                <a href="{{ route('evaluasi.printer') }}" wire:navigate @class(['flex min-h-11 items-center gap-1.5 rounded-[10px] border border-line px-3', 'bg-primary text-on-primary' => $jenis === 'printer'])>
                    <x-tabler-printer class="size-4" aria-hidden="true" />
                    Printer
                </a>
            </div>

            <p class="mt-3 mb-1 text-xs text-muted">
                Total {{ count($daftar) }} perangkat aktif · <span class="text-ok">{{ $ringkasan['layak'] }} Layak</span> · <span class="text-warn">{{ $ringkasan['perhatikan'] }} Perlu Diperhatikan</span> · <span class="text-bad">{{ $ringkasan['ganti'] }} Perlu Diganti</span>
                @unless ($admin)
                    <span class="mt-1 block">Nama dan serial disamarkan. Masuk sebagai Admin untuk data lengkap.</span>
                @endunless
            </p>

            @if ($daftar->isEmpty())
                <x-empty-state>Belum ada perangkat aktif untuk dievaluasi.</x-empty-state>
            @else
                <div x-data="{ halaman: 1 }" class="mt-3">
                    <ul class="flex flex-col gap-3">
                        @foreach ($daftar as $item)
                            <li x-show="halaman === {{ intdiv($loop->index, 5) + 1 }}" @if ($loop->index >= 5) style="display: none" @endif class="rounded-[10px] border border-line p-3">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-semibold break-words">{{ $item['nama'] }}</p>
                                        <p class="text-xs break-words text-muted">Serial: {{ $item['serial'] }}</p>
                                    </div>
                                    <span @class(['shrink-0 text-sm font-semibold', 'text-ok' => $item['status'] === 'layak', 'text-warn' => $item['status'] === 'perhatikan', 'text-bad' => $item['status'] === 'ganti'])>
                                        {{ $item['label'] }}
                                    </span>
                                </div>

                                @if ($item['catatan_khusus'])
                                    <p class="mt-2 rounded-[10px] border border-line bg-input p-2 text-xs text-bad">{{ $item['catatan_khusus'] }}</p>
                                @endif

                                <dl class="mt-2 grid gap-2 sm:grid-cols-2">
                                    @foreach ($item['parameter'] as $p)
                                        <div class="rounded-[10px] bg-input p-2">
                                            <dt class="flex items-center justify-between gap-2 text-xs font-semibold">
                                                {{ $p['nama'] }}
                                                <span @class(['text-ok' => $p['status'] === 'layak', 'text-warn' => $p['status'] === 'perhatikan', 'text-bad' => $p['status'] === 'ganti'])>{{ $p['label'] }}</span>
                                            </dt>
                                            <dd class="mt-0.5 text-xs text-muted break-words">{{ $p['nilai'] }}</dd>
                                            <dd class="mt-1 text-xs break-words">{{ $p['alasan'] }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </li>
                        @endforeach
                    </ul>
                    <x-pager :total="count($daftar)" />
                </div>
            @endif
        </section>
    @endif
</x-layouts.app>
