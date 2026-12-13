<div
    x-data="{
        theme: 'system',
        init() {
            try { this.theme = localStorage.getItem('theme') || 'system' } catch (e) {}
            matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => this.apply())
        },
        set(value) {
            this.theme = value
            try {
                value === 'system' ? localStorage.removeItem('theme') : localStorage.setItem('theme', value)
            } catch (e) {}
            this.apply()
        },
        apply() {
            const dark = this.theme === 'dark' || (this.theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches)
            document.documentElement.classList.toggle('dark', dark)
        },
    }"
    class="flex gap-0.5 rounded-xl border border-line bg-input p-0.5"
    role="group"
    aria-label="Pilih tema"
>
    @foreach (['light' => ['Terang', 'sun'], 'dark' => ['Gelap', 'moon'], 'system' => ['Ikuti perangkat', 'device-laptop']] as $value => [$label, $icon])
        <button
            type="button"
            class="grid size-11 cursor-pointer place-items-center rounded-lg text-muted"
            :class="theme === '{{ $value }}' && 'bg-panel text-ink shadow-sm'"
            :aria-pressed="theme === '{{ $value }}'"
            x-on:click="set('{{ $value }}')"
            aria-label="{{ $label }}"
            title="{{ $label }}"
        >
            <x-dynamic-component :component="'tabler-'.$icon" class="size-5" aria-hidden="true" />
        </button>
    @endforeach
</div>
