@props(['name', 'label', 'pilihan', 'terpilih' => null])

{{-- Atribut tambahan (x-model, required) diteruskan ke setiap tombol pilihan. --}}
<fieldset>
    <legend class="mb-1.5 text-sm font-semibold">{{ $label }}</legend>
    <div class="flex flex-wrap gap-2">
        @foreach ($pilihan as $nilai => $teks)
            <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-[10px] border border-line px-3 text-sm has-checked:bg-line has-checked:font-semibold">
                <input type="radio" name="{{ $name }}" value="{{ $nilai }}" {{ $attributes->class('size-4 accent-(--primary)') }} @checked(old($name, $terpilih) === $nilai)>
                {{ $teks }}
            </label>
        @endforeach
    </div>
    @error($name) <p class="mt-1.5 text-sm text-bad" role="alert">{{ $message }}</p> @enderror
</fieldset>
