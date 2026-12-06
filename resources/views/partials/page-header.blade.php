@props(['title', 'subtitle' => null, 'crumb' => null])

<section class="relative overflow-hidden border-b-2 border-[#4A0803] bg-gradient-to-r from-[#3d0804] via-[#7A140C] to-[#B81D13]">
    <div class="pointer-events-none absolute inset-0">
        <div class="absolute -right-20 -top-24 h-64 w-64 rounded-full bg-[#ff5a4d]/15 blur-3xl"></div>
        <div class="absolute -bottom-24 left-10 h-48 w-48 rounded-full bg-[#5A0A04]/60 blur-3xl"></div>
    </div>
    <div class="relative mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
        @if ($crumb)
            <div class="mb-2 text-[11px] font-bold uppercase tracking-[0.3em] text-white/60">{{ $crumb }}</div>
        @endif
        <h1 class="font-display text-3xl font-black uppercase tracking-wide text-white sm:text-4xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-2 max-w-2xl text-sm text-white/75">{{ $subtitle }}</p>
        @endif
        <div class="mt-4 h-1 w-16 bg-[#ff5a4d]"></div>
    </div>
</section>
