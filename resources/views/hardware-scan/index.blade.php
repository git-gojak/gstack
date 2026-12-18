<x-layouts.app title="Scan Perangkat" subtitle="Hardware Scanner" sumber="Skrip lokal (log.ps1 / log.sh)">
    <div class="mx-auto max-w-xl rounded-2xl border border-line bg-panel p-4 lg:p-5">
        <h2 class="text-lg font-bold">Scan Perangkat</h2>
        <p class="mt-1 text-sm text-muted">Jalankan skrip pemindai di komputer yang mau dicek, lalu bandingkan hasilnya sebelum disimpan.</p>

        @if (session('pesan'))
            <p class="mt-3 rounded-[10px] border border-line bg-input p-3 text-sm text-ok" role="status">{{ session('pesan') }}</p>
        @endif
        @error('simpan')
            <p class="mt-3 rounded-[10px] border border-line bg-input p-3 text-sm text-bad" role="alert">{{ $message }}</p>
        @enderror
        @error('scan_id')
            <p class="mt-3 rounded-[10px] border border-line bg-input p-3 text-sm text-bad" role="alert">{{ $message }}</p>
        @enderror
        @error('pengguna')
            <p class="mt-3 rounded-[10px] border border-line bg-input p-3 text-sm text-bad" role="alert">{{ $message }}</p>
        @enderror

        <div id="hw-status" class="mt-4 flex items-center gap-2 rounded-[10px] border border-line bg-input p-3 text-sm" role="status">
            <x-tabler-scan class="size-5 shrink-0" aria-hidden="true" />
            <span>Menghubungi pemindai lokal...</span>
        </div>

        <div id="hw-petunjuk" class="mt-3 hidden">
            <p class="text-sm">Pemindai lokal belum aktif. Jalankan salah satu perintah ini di komputer yang mau dicek, lalu klik "Coba Lagi".</p>
            <p class="mt-2 text-xs font-semibold text-muted">Windows (PowerShell)</p>
            <code class="mt-1 block overflow-x-auto rounded-[10px] border border-line bg-input p-2 text-xs">irm "{{ url('/log.ps1') }}" | iex</code>
            <p class="mt-2 text-xs font-semibold text-muted">Linux</p>
            <code class="mt-1 block overflow-x-auto rounded-[10px] border border-line bg-input p-2 text-xs">bash &lt;(curl -fsSL "{{ url('/log.sh') }}")</code>
            <button type="button" id="hw-coba-lagi" class="mt-3 flex min-h-11 w-full items-center justify-center gap-2 rounded-[10px] border border-line px-4 font-semibold">
                <x-tabler-refresh class="size-5" aria-hidden="true" />
                Coba Lagi
            </button>
        </div>

        <form id="hw-form" method="POST" action="{{ route('hardware-scan.simpan') }}" data-tampil="flex" class="mt-4 hidden flex-col gap-5">
            @csrf
            <input type="hidden" name="scan_id" id="hw-scan_id">
            <input type="hidden" name="serial" id="hw-serial">
            <input type="hidden" name="scan_terakhir" id="hw-scan_terakhir">
            @foreach (['komputer', 'merek', 'model', 'cpu', 'core', 'thread', 'ram', 'storage', 'gpu', 'os'] as $bidang)
                <input type="hidden" name="{{ $bidang }}" id="hw-{{ $bidang }}">
            @endforeach

            <div id="hw-perbandingan" class="overflow-x-auto rounded-[10px] border border-line">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-line text-left text-xs text-muted">
                            <th class="p-2 font-semibold">Spesifikasi</th>
                            <th class="p-2 font-semibold">Data Lama</th>
                            <th class="p-2 font-semibold">Hasil Scan</th>
                        </tr>
                    </thead>
                    <tbody id="hw-perbandingan-isi"></tbody>
                </table>
            </div>

            <div id="hw-tahun" class="hidden">
                <x-field name="tahun" label="Tahun Perolehan" type="number" />
                <p class="mt-1 text-xs text-muted">Wajib diisi karena ini komputer baru.</p>
            </div>

            <div>
                <label for="pengguna" class="mb-1.5 block text-sm font-semibold">Pengguna</label>
                <input id="pengguna" name="pengguna" type="text" maxlength="150" required value="{{ old('pengguna') }}" class="min-h-11 w-full rounded-[10px] border border-line bg-input px-3 text-base text-ink">
                @error('pengguna') <p class="mt-1.5 text-sm text-bad" role="alert">{{ $message }}</p> @enderror
            </div>

            <x-button>Simpan Hasil Scan</x-button>
        </form>

        <noscript>
            <p class="mt-3 text-sm text-bad">Hardware Scanner butuh JavaScript aktif di browser.</p>
        </noscript>
    </div>

    @vite(['resources/js/hardware-scan.js'])
</x-layouts.app>
