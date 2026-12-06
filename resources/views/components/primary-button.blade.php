<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 bg-neon-500 text-ink-950 font-semibold text-sm hover:bg-neon-400 transition disabled:opacity-50']) }}>
    {{ $slot }}
</button>
