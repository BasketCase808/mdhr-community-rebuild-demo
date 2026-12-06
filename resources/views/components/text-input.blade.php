@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-ink-600 bg-ink-850 text-zinc-200 placeholder-zinc-500 focus:border-neon-500 focus:ring-1 focus:ring-neon-500/40 rounded-lg']) }}>
