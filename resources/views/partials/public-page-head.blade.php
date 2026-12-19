<section class="border-b border-slate-200 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
        <p class="text-xs font-bold uppercase tracking-wider text-gold">{{ $eyebrow }}</p>
        <h1 class="mt-2 font-display text-3xl sm:text-4xl lg:text-5xl font-bold text-brand-deep max-w-3xl">
            {{ $heading }}
        </h1>
        @if (! empty($lead))
            <p class="mt-3 text-base sm:text-lg text-concrete max-w-2xl leading-relaxed">
                {{ $lead }}
            </p>
        @endif
    </div>
</section>
