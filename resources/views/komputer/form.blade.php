@php($ubah = $komputer !== null)
@php($nilai = fn (string $kolom) => old($kolom, $komputer->$kolom ?? null))

<x-layouts.app title="Komputer" subtitle="{{ $ubah ? 'Ubah komputer' : 'Tambah komputer' }}" sumber="Database contoh">
    <div class="mx-auto max-w-xl rounded-2xl border border-line bg-panel p-4 lg:p-5">
        <h2 class="text-lg font-bold">{{ $ubah ? 'Ubah Komputer' : 'Tambah Komputer' }}</h2>
        <p class="mt-1 text-sm text-muted">Kolom bertanda (wajib) harus diisi. Komputer tidak bisa dihapus, hanya diarsipkan.</p>

        @error('simpan')
            <p class="mt-3 rounded-[10px] border border-line bg-input p-3 text-sm text-bad" role="alert">{{ $message }}</p>
        @enderror

        <form
            method="POST"
            action="{{ $ubah ? route('komputer.perbarui', $komputer->id) : route('komputer.simpan') }}"
            class="mt-4 flex flex-col gap-4"
            x-data="{ mengirim: false }"
            x-on:submit="if (mengirim) { $event.preventDefault() } else { mengirim = true }"
            x-on:pageshow.window="mengirim = false"
        >
            @csrf
            @if ($ubah) @method('PUT') @endif

            <x-field name="komputer" label="Computer Name (wajib)" :value="$nilai('komputer')" maxlength="100" required />
            @if ($ubah)
                <div>
                    <p class="mb-1.5 text-sm font-semibold">Serial</p>
                    <p class="min-h-11 rounded-[10px] border border-line bg-input px-3 py-2.5 text-base break-all text-muted">{{ $komputer->serial }}</p>
                    <p class="mt-1 text-xs text-muted">Serial tidak bisa diubah.</p>
                </div>
            @else
                <x-field name="serial" label="Serial (wajib)" :value="old('serial')" maxlength="100" required />
            @endif
            <x-field name="merek" label="Manufacturer" :value="$nilai('merek')" maxlength="200" />
            <x-field name="model" label="Model" :value="$nilai('model')" maxlength="200" />
            <x-field name="tahun" label="Tahun" type="number" :value="$nilai('tahun')" inputmode="numeric" min="1990" />
            <x-field name="pengguna" label="Pengguna" :value="$nilai('pengguna')" maxlength="200" />
            <x-field name="cpu" label="CPU" :value="$nilai('cpu')" maxlength="200" />
            <div class="grid grid-cols-2 gap-3">
                <x-field name="core" label="Core" type="number" :value="$nilai('core')" inputmode="numeric" min="0" />
                <x-field name="thread" label="Thread" type="number" :value="$nilai('thread')" inputmode="numeric" min="0" />
            </div>
            <x-field name="ram" label="RAM" :value="$nilai('ram')" maxlength="200" />
            <x-field name="storage" label="Storage" :value="$nilai('storage')" maxlength="200" />
            <x-field name="gpu" label="GPU" :value="$nilai('gpu')" maxlength="200" />
            <x-field name="os" label="Operating System" :value="$nilai('os')" maxlength="200" />

            <div class="flex flex-col gap-2">
                <x-button x-bind:disabled="mengirim">Simpan</x-button>
                <a href="{{ route('komputer') }}" wire:navigate class="flex min-h-11 items-center justify-center text-sm underline">Batal</a>
            </div>
        </form>
    </div>
</x-layouts.app>
