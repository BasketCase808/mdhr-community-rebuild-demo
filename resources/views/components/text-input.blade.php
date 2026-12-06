@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border border-ink-600 bg-ink-850 px-3 py-2 text-sm text-zinc-200 placeholder-zinc-500 focus:border-neon-500 focus:ring-1 focus:ring-neon-500/40']) }}>
