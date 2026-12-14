@props(['title', 'subtitle'])

<section {{ $attributes->class('min-w-0 rounded-2xl border border-line bg-panel p-5') }}>
    <h2 class="text-base font-semibold">{{ $title }}</h2>
    <p class="mt-0.5 mb-4 text-[13px] text-muted">{{ $subtitle }}</p>
    {{ $slot }}
</section>
