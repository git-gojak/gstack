@php($ubah = $printer !== null)
@php($nilai = fn (string $kolom) => old($kolom, $printer->$kolom ?? null))

<x-layouts.app title="Printer" subtitle="{{ $ubah ? 'Ubah printer' : 'Tambah printer' }}" sumber="Database contoh">
    <div class="mx-auto max-w-xl rounded-2xl border border-line bg-panel p-4 lg:p-5">
        <h2 class="text-lg font-bold">{{ $ubah ? 'Ubah Printer' : 'Tambah Printer' }}</h2>
        <p class="mt-1 text-sm text-muted">Kolom bertanda (wajib) harus diisi. Printer tidak bisa dihapus, hanya diarsipkan.</p>

        @error('simpan')
            <p class="mt-3 rounded-[10px] border border-line bg-input p-3 text-sm text-bad" role="alert">{{ $message }}</p>
        @enderror

        <form
            method="POST"
            action="{{ $ubah ? route('printer.perbarui', $printer->id) : route('printer.simpan') }}"
            class="mt-4 flex flex-col gap-4"
            x-data="{ mengirim: false }"
            x-on:submit="if (mengirim) { $event.preventDefault() } else { mengirim = true }"
            x-on:pageshow.window="mengirim = false"
        >
            @csrf
            @if ($ubah) @method('PUT') @endif

            @if ($ubah)
                <div>
                    <p class="mb-1.5 text-sm font-semibold">Serial Number</p>
                    <p class="min-h-11 rounded-[10px] border border-line bg-input px-3 py-2.5 text-base break-all text-muted">{{ $printer->serial }}</p>
                    <p class="mt-1 text-xs text-muted">Serial tidak bisa diubah.</p>
                </div>
            @else
                <x-field name="serial" label="Serial Number (wajib)" :value="old('serial')" maxlength="100" required />
            @endif
            <x-field name="unit" label="Unit" :value="$nilai('unit')" maxlength="100" />
            <x-field name="merek" label="Merek" :value="$nilai('merek')" maxlength="100" />
            <x-field name="model" label="Model" :value="$nilai('model')" maxlength="100" />
            <x-field name="tinta" label="Jenis Tinta" :value="$nilai('tinta')" maxlength="100" />
            <div>
                <x-field name="ftp" label="Tanggal FTP" type="date" :value="$nilai('ftp')" />
                <p class="mt-1 text-xs text-muted">Masa Pakai dihitung otomatis dari tanggal ini.</p>
            </div>

            <div class="flex flex-col gap-2">
                <x-button x-bind:disabled="mengirim">Simpan</x-button>
                <a href="{{ route('printer') }}" wire:navigate class="flex min-h-11 items-center justify-center text-sm underline">Batal</a>
            </div>
        </form>
    </div>
</x-layouts.app>
