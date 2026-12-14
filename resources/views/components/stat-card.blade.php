@props(['label', 'judul', 'ikon', 'warna', 'nilai', 'rincian'])

{{-- HP: ikon, angka, label. Desktop: judul dan ikon sebaris, angka, rincian. --}}
<div class="relative flex min-w-0 flex-col rounded-2xl border border-line bg-panel p-[15px] lg:p-[19px]">
    <x-dynamic-component :component="'tabler-'.$ikon" class="size-5 {{ $warna }} lg:absolute lg:top-[19px] lg:right-[19px]" aria-hidden="true" />
    <p class="hidden pr-7 text-[13px] text-muted lg:block">{{ $judul }}</p>
    <p class="mt-3 text-[28px] leading-none font-bold lg:mt-5 lg:text-[32px]">{{ $nilai }}</p>
    <p class="mt-2.5 text-xs text-muted lg:hidden">{{ $label }}</p>
    <p class="mt-3 hidden text-xs text-muted lg:block">{{ $rincian }}</p>
</div>
