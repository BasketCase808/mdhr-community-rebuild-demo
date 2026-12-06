@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1']) }}>
    {{ $value ?? $slot }}
</label>
