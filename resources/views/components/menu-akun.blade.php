{{-- Tombol akun di kanan atas: "Masuk" untuk pengunjung, inisial + menu untuk Admin. --}}
@guest
    <a href="{{ route('login') }}" wire:navigate class="grid size-11 place-items-center rounded-full border border-line bg-panel text-[11px] font-bold">Masuk</a>
@endguest

@auth
    <div class="relative" x-data="{ buka: false }" x-on:keydown.escape.window="buka = false" x-on:click.outside="buka = false">
        <button
            type="button"
            class="grid size-11 cursor-pointer place-items-center rounded-full border border-line bg-panel text-[13px] font-bold"
            x-on:click="buka = ! buka"
            x-bind:aria-expanded="buka"
            aria-label="Menu akun {{ auth()->user()->nama }}"
        >{{ mb_strtoupper(mb_substr(auth()->user()->nama ?: 'AD', 0, 2)) }}</button>

        <div x-show="buka" style="display: none" class="absolute right-0 z-30 mt-2 w-56 rounded-xl border border-line bg-panel p-1 shadow-lg">
            <p class="truncate px-3 pt-2 text-sm font-semibold">{{ auth()->user()->nama }}</p>
            <p class="truncate px-3 pb-2 text-xs text-muted">{{ auth()->user()->email }}</p>
            <hr class="border-line">
            <a href="{{ route('akun.password') }}" wire:navigate class="flex min-h-11 items-center rounded-[10px] px-3 text-[15px]">Ganti password</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex min-h-11 w-full cursor-pointer items-center rounded-[10px] px-3 text-left text-[15px] text-bad">Keluar</button>
            </form>
        </div>
    </div>
@endauth
