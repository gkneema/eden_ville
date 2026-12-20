@extends('layouts.public')

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-7 efios-reveal">
            <p class="text-xs font-bold uppercase tracking-wider text-gold">Nairobi · East &amp; Central Africa · Reg. {{ $company['registration_no'] }}</p>
            <h1 class="mt-3 font-display text-4xl sm:text-5xl lg:text-6xl font-extrabold text-brand-deep leading-[1.06]">
                Engineered Delivery From Feasibility to Handover.
            </h1>
            <p class="mt-5 text-base sm:text-lg text-concrete max-w-2xl leading-relaxed">
                Edenville Constructions Limited integrates civil engineering, building construction, MEP infrastructure, and digital project governance under one accountable team.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('contact') }}" class="inline-flex min-h-[48px] items-center rounded-xl bg-brand px-6 text-sm font-bold text-white shadow-xs hover:bg-brand-deep transition">
                    Start a Project Enquiry
                </a>
                <a href="{{ route('services.index') }}" class="inline-flex min-h-[48px] items-center rounded-xl border border-slate-300 bg-white px-6 text-sm font-bold text-charcoal hover:bg-slate-50 transition">
                    Explore 12 Capabilities
                </a>
                <a href="{{ route('library') }}" class="inline-flex min-h-[48px] items-center px-3 text-sm font-semibold text-brand underline">
                    Pre-Construction Checklists
                </a>
            </div>
        </div>

        <div class="lg:col-span-5 efios-reveal efios-delay-1">
            <div class="relative rounded-3xl border border-slate-300 bg-white p-6 edv-blueprint shadow-sm">
                <div class="rounded-2xl border border-gold/60 bg-white/95 p-6 space-y-4">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-gold">Operating Baseline</p>
                    <h2 class="font-display text-xl font-bold text-brand-deep">Six Intelligence &amp; Delivery Controls</h2>
                    <ul class="space-y-2 text-sm text-charcoal">
                        <li class="flex items-center justify-between gap-3 border-b border-slate-100 pb-2">
                            <span>Structural &amp; Civil Checks</span>
                            <span class="font-mono text-xs font-bold text-brand shrink-0 whitespace-nowrap">EFIOS-ENG</span>
                        </li>
                        <li class="flex items-center justify-between gap-3 border-b border-slate-100 pb-2">
                            <span>BOQ &amp; Take-Off Governance</span>
                            <span class="font-mono text-xs font-bold text-brand shrink-0 whitespace-nowrap">EFIOS-COM</span>
                        </li>
                        <li class="flex items-center justify-between gap-3 border-b border-slate-100 pb-2">
                            <span>Controlled FOR CONSTRUCTION Vault</span>
                            <span class="font-mono text-xs font-bold text-brand shrink-0 whitespace-nowrap">FOUR-EYES</span>
                        </li>
                        <li class="flex items-center justify-between gap-3">
                            <span>Direct Site Supervision &amp; MEP</span>
                            <span class="font-mono text-xs font-bold text-brand shrink-0 whitespace-nowrap">KE / EA</span>
                        </li>
                    </ul>
                    <p class="text-xs text-concrete pt-1">{{ $company['address_line1'] }}</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Credibility Strip -->
<section class="border-y border-slate-200 bg-white py-5">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-2 lg:grid-cols-4 gap-4 text-xs sm:text-sm font-semibold text-concrete">
        <div>01 · Design &amp; Build Execution</div>
        <div>02 · Reconciled BOQ Provenance</div>
        <div>03 · Four-Eyes Document Release</div>
        <div>04 · Kenya DPA 2019 Privacy Controls</div>
    </div>
</section>

<!-- 12 Specialist Disciplines Matrix -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-14">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8 efios-reveal">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-gold">Capabilities Matrix</p>
            <h2 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-brand-deep">Twelve Engineering &amp; Construction Trades</h2>
        </div>
        <a href="{{ route('services.index') }}" class="text-sm font-bold text-brand hover:underline">View full trade specifications &rarr;</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        @foreach ($services as $slug => $svc)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs flex flex-col justify-between gap-3 efios-reveal hover:border-brand transition">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gold">{{ $svc['category'] }}</p>
                    <h3 class="mt-1.5 font-display text-lg font-bold text-charcoal">{{ $svc['title'] }}</h3>
                    <p class="mt-2 text-xs text-concrete leading-relaxed">{{ $svc['summary'] }}</p>
                </div>
                <a href="{{ route('services.show', $slug) }}" class="text-xs font-bold text-brand hover:underline">
                    Explore scope &rarr;
                </a>
            </article>
        @endforeach
    </div>
</section>

<!-- Case Studies -->
<section class="border-t border-slate-200 bg-white py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gold">Selected Portfolio</p>
                <h2 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-brand-deep">Representative Works &amp; Delivery Cases</h2>
            </div>
            <a href="{{ route('projects') }}" class="text-sm font-bold text-brand hover:underline">All projects &rarr;</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @foreach ($projects as $project)
                <article class="rounded-2xl border border-slate-200 bg-canvas p-6 space-y-2 efios-reveal">
                    <div class="flex items-center justify-between text-xs font-bold">
                        <span class="rounded-full bg-mint px-2.5 py-0.5 text-brand-deep">{{ $project['sector'] }}</span>
                        <span class="text-concrete font-mono">{{ $project['code'] }}</span>
                    </div>
                    <h3 class="font-display text-xl font-bold text-charcoal pt-1">{{ $project['title'] }}</h3>
                    <p class="text-xs font-medium text-brand">{{ $project['location'] }}</p>
                    <p class="text-sm text-concrete">{{ $project['scope'] }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<!-- Latest Approved Industry News -->
@if ($newsItems->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-14">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-gold">Market &amp; Industry Dispatch</p>
            <h2 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-brand-deep">Moderated Construction Briefings</h2>
        </div>
        <a href="{{ route('news') }}" class="text-sm font-bold text-brand hover:underline">All news briefings &rarr;</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @foreach ($newsItems as $item)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-2 efios-reveal">
                <p class="text-[11px] font-bold uppercase tracking-wider text-gold">
                    {{ strtoupper(str_replace('-', ' ', $item->region)) }} · {{ $item->date_label ?? 'Briefing' }}
                </p>
                <h3 class="font-display text-lg font-bold text-charcoal">{{ $item->title }}</h3>
                <p class="text-sm text-concrete line-clamp-3">{{ $item->excerpt }}</p>
                <p class="text-xs text-slate-500 pt-1">Source: {{ $item->source_name }}</p>
            </article>
        @endforeach
    </div>
</section>
@endif

<!-- Primary CTA -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-8">
    <div class="rounded-3xl bg-brand-deep text-white p-8 sm:p-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-gold">Ready to Scope Your Build?</p>
            <h2 class="mt-2 font-display text-2xl sm:text-3xl font-bold">Submit Drawings, Site Details, or Quote Requirements</h2>
            <p class="mt-2 text-sm text-slate-200 max-w-2xl">
                Protected by explicit privacy consent and tracked end-to-end inside Edenville EFIOS.
            </p>
        </div>
        <div class="flex flex-wrap gap-3 shrink-0">
            <a href="{{ route('contact') }}" class="inline-flex min-h-[48px] items-center rounded-xl bg-gold px-6 text-sm font-bold text-charcoal hover:bg-amber-300 transition">
                Start a Project
            </a>
            <a href="{{ route('shop') }}" class="inline-flex min-h-[48px] items-center rounded-xl border border-white/30 px-5 text-sm font-bold text-white hover:bg-white/10 transition">
                Browse Quote Catalog
            </a>
        </div>
    </div>
</section>
@endsection
