@props(['name', 'label', 'type' => 'text', 'value' => null])

<div>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-semibold">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ $value ?? old($name) }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-galat" @enderror
        {{ $attributes->class('min-h-11 w-full rounded-[10px] border border-line bg-input px-3 text-base text-ink') }}
    >
    @error($name)
        <p id="{{ $name }}-galat" class="mt-1.5 text-sm text-bad" role="alert">{{ $message }}</p>
    @enderror
</div>
