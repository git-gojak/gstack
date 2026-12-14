{{-- Dipakai di dalam x-data="{ halaman: 1 }". --}}
@props(['total', 'per' => 5])

@if ($total > $per)
    @php($akhir = (int) ceil($total / $per))
    <div class="mt-3 flex items-center justify-between gap-2 text-xs text-muted">
        <span>Halaman <span x-text="halaman">1</span> dari {{ $akhir }} · {{ $total }} data</span>
        <span class="flex gap-2">
            <button type="button" class="grid size-11 cursor-pointer place-items-center rounded-[10px] border border-line disabled:opacity-40" x-on:click="halaman--" :disabled="halaman === 1" aria-label="Halaman sebelumnya">
                <x-tabler-chevron-left class="size-4" aria-hidden="true" />
            </button>
            <button type="button" class="grid size-11 cursor-pointer place-items-center rounded-[10px] border border-line disabled:opacity-40" x-on:click="halaman++" :disabled="halaman === {{ $akhir }}" aria-label="Halaman berikutnya">
                <x-tabler-chevron-right class="size-4" aria-hidden="true" />
            </button>
        </span>
    </div>
@endif
