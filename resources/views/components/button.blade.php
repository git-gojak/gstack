<button {{ $attributes->merge(['type' => 'submit'])->class('min-h-11 w-full cursor-pointer rounded-[10px] bg-primary px-4 font-semibold text-on-primary') }}>
    {{ $slot }}
</button>
