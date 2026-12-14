{{-- Dua pilihan sesuai docs/desain. Sebelum dipilih, mengikuti tema perangkat. --}}
<div
    x-data="{
        set(value) {
            try { localStorage.setItem('theme', value) } catch (e) {}
            document.documentElement.classList.toggle('dark', value === 'dark')
        },
    }"
    class="flex gap-0.5 rounded-xl border border-line bg-input p-0.5"
    role="group"
    aria-label="Pilih tema"
>
    <button type="button" class="grid size-10 cursor-pointer place-items-center rounded-[10px] bg-panel text-ink shadow-sm dark:bg-transparent dark:text-muted dark:shadow-none" x-on:click="set('light')" aria-label="Terang" title="Terang">
        <x-tabler-sun class="size-5" aria-hidden="true" />
    </button>
    <button type="button" class="grid size-10 cursor-pointer place-items-center rounded-[10px] text-muted dark:bg-panel dark:text-ink dark:shadow-sm" x-on:click="set('dark')" aria-label="Gelap" title="Gelap">
        <x-tabler-moon class="size-5" aria-hidden="true" />
    </button>
</div>
