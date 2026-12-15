{{-- Tabel lebar digeser di dalam kotaknya; halaman tidak ikut geser. --}}
<div class="overflow-x-auto">
    <table {{ $attributes->class('w-full text-left text-sm') }}>
        <thead class="border-b border-line text-xs text-muted">
            {{ $head }}
        </thead>
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
