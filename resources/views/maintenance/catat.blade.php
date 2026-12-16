@php($layanan = \App\Services\CatatMaintenanceService::class)

<x-layouts.app title="Maintenance" subtitle="Catat maintenance" sumber="Database contoh">
    <div class="mx-auto max-w-xl rounded-2xl border border-line bg-panel p-4 lg:p-5">
        <h2 class="text-lg font-bold">Catat Maintenance</h2>
        <p class="mt-1 text-sm text-muted">Catatan yang sudah disimpan tidak bisa diubah atau dihapus.</p>

        @error('simpan')
            <p class="mt-3 rounded-[10px] border border-line bg-input p-3 text-sm text-bad" role="alert">{{ $message }}</p>
        @enderror

        @if ($perangkat === null)
            <p class="mt-4 text-sm text-bad" role="alert">Daftar perangkat gagal dimuat. Coba muat ulang halaman.</p>
        @else
            <form
                method="POST"
                action="{{ route('maintenance.simpan') }}"
                class="mt-4 flex flex-col gap-5"
                x-data="{ cari: '', kegiatan: @js(old('kegiatan', 'Perawatan')), mengirim: false }"
                x-on:submit="if (mengirim || ! confirm('Simpan catatan ini? Tidak bisa diubah atau dihapus.')) { $event.preventDefault() } else { mengirim = true }"
                x-on:pageshow.window="mengirim = false"
            >
                @csrf
                <input type="hidden" name="dari_qr" value="{{ $dariQr ? '1' : '0' }}">

                @if ($dariQr)
                    <p class="rounded-[10px] border border-line bg-input p-3 text-sm" role="status">Perangkat dari pindai QR sudah dipilih di bawah.</p>
                @endif

                <fieldset>
                    <legend class="mb-1.5 text-sm font-semibold">Perangkat</legend>
                    <label for="cari-perangkat" class="sr-only">Cari perangkat</label>
                    <input id="cari-perangkat" type="search" x-model="cari" x-on:keydown.enter.prevent placeholder="Ketik nama atau serial..." class="min-h-11 w-full rounded-[10px] border border-line bg-input px-3 text-base text-ink">
                    <div class="mt-2 max-h-60 overflow-y-auto rounded-[10px] border border-line">
                        @forelse ($perangkat as $p)
                            <label class="flex min-h-11 cursor-pointer items-center gap-3 border-b border-line px-3 py-2 has-checked:bg-line" data-teks="{{ mb_strtolower($p['jenis'].' '.$p['nama'].' '.$p['rincian'].' '.$p['serial']) }}" x-show="$el.dataset.teks.includes(cari.trim().toLowerCase())">
                                <input type="radio" name="perangkat" value="{{ $p['kunci'] }}" class="size-4 shrink-0 accent-(--primary)" @checked(old('perangkat', $terpilih) === $p['kunci'])>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold break-words">{{ $p['nama'] ?: '-' }}</span>
                                    <span class="block text-xs break-words text-muted">{{ $p['jenis'] }} · {{ $p['rincian'] ?: '-' }} · {{ $p['serial'] ?: '-' }}</span>
                                </span>
                            </label>
                        @empty
                            <p class="p-3 text-sm text-muted">Belum ada perangkat aktif.</p>
                        @endforelse
                    </div>
                    @error('perangkat') <p class="mt-1.5 text-sm text-bad" role="alert">{{ $message }}</p> @enderror
                </fieldset>

                <x-field name="tanggal" label="Tanggal" type="date" :value="old('tanggal', $hariIni)" required />

                <x-radio-group name="kegiatan" label="Kegiatan" :pilihan="array_combine($layanan::KEGIATAN, $layanan::KEGIATAN)" terpilih="Perawatan" x-model="kegiatan" />

                <div x-show="kegiatan === 'Perbaikan'">
                    <x-radio-group name="kerusakan" label="Jenis Kerusakan" :pilihan="array_combine($layanan::KERUSAKAN, $layanan::KERUSAKAN)" x-bind:required="kegiatan === 'Perbaikan'" />
                </div>

                <div>
                    <label for="keterangan" class="mb-1.5 block text-sm font-semibold">Keterangan</label>
                    <textarea id="keterangan" name="keterangan" rows="3" maxlength="500" required class="w-full rounded-[10px] border border-line bg-input px-3 py-2 text-base text-ink">{{ old('keterangan') }}</textarea>
                    @error('keterangan') <p class="mt-1.5 text-sm text-bad" role="alert">{{ $message }}</p> @enderror
                </div>

                <x-radio-group name="kondisi" label="Kondisi Perangkat" :pilihan="array_combine($layanan::KONDISI, $layanan::KONDISI)" required />
                <x-radio-group name="refill" label="Refill" :pilihan="$layanan::REFILL" terpilih="T" />
                <x-radio-group name="teknisi" label="Penanganan" :pilihan="array_combine($layanan::PENANGANAN, $layanan::PENANGANAN)" terpilih="Teknisi" />

                <p class="text-xs text-muted">Jadwal berikutnya dihitung otomatis untuk Perawatan: komputer 6 bulan, printer 3 bulan. Perbaikan tanpa jadwal.</p>

                <div class="flex flex-col gap-2">
                    <x-button x-bind:disabled="mengirim">Simpan</x-button>
                    <a href="{{ $dariQr ? route('qr.pindai') : route('maintenance') }}" class="flex min-h-11 items-center justify-center text-sm underline">Batal</a>
                </div>
            </form>
        @endif
    </div>
</x-layouts.app>
