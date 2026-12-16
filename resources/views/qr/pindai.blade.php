<x-layouts.app title="Pindai QR" subtitle="Pindai QR perangkat" sumber="Kamera perangkat">
    <div class="mx-auto max-w-md rounded-2xl border border-line bg-panel p-4 lg:p-5">
        <h2 class="text-lg font-bold">Pindai QR Perangkat</h2>
        <p class="mt-1 text-sm text-muted">Arahkan kamera ke stiker QR di komputer atau printer.</p>

        <div id="qr-reader" data-info-base="{{ url('/qr') }}" class="mt-4 aspect-square w-full overflow-hidden rounded-[10px] border border-line bg-input"></div>

        <p id="qr-status" class="mt-3 flex items-center gap-2 text-sm text-muted" role="status">
            <x-tabler-qrcode class="size-4" aria-hidden="true" />
            <span>Menyiapkan kamera...</span>
        </p>

        <noscript>
            <p class="mt-3 text-sm text-bad">Pemindai QR butuh JavaScript aktif di browser.</p>
        </noscript>

        <p class="mt-4 text-xs text-muted">Tidak bisa pakai kamera? Ketik serial yang tertulis di stiker.</p>
        <div class="mt-2 flex gap-2" x-data="{ serial: '', cari() { const s = this.serial.trim(); if (s) window.location.href = @js(url('/qr')) + '/' + encodeURIComponent(s) } }">
            <label for="serial-manual" class="sr-only">Serial perangkat</label>
            <input id="serial-manual" type="text" x-model="serial" maxlength="200" placeholder="Serial perangkat" class="min-h-11 min-w-0 flex-1 rounded-[10px] border border-line bg-input px-3 text-base text-ink" x-on:keydown.enter.prevent="cari()">
            <button type="button" x-on:click="cari()" class="flex min-h-11 items-center justify-center gap-2 rounded-[10px] border border-line px-4 font-semibold">
                <x-tabler-search class="size-5" aria-hidden="true" />
                Cari
            </button>
        </div>
    </div>

    @vite(['resources/js/qr-scan.js'])
</x-layouts.app>
