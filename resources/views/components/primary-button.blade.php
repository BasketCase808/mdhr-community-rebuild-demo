<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 bg-neon-600 text-white font-semibold text-sm hover:bg-neon-500 transition disabled:opacity-50']) }}>
    {{ $slot }}
</button>
