<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 border border-ink-600 text-zinc-300 text-sm font-semibold hover:border-neon-500/60 hover:text-neon-300 transition disabled:opacity-50']) }}>
    {{ $slot }}
</button>
