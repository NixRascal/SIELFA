@props(['value'])

<label {{ $attributes->merge(['class' => 'form-label text-white fw-bold']) }}>
    {{ $value ?? $slot }}
</label>
