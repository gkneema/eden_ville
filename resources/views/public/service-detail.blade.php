@extends('layouts.public')

@section('content')
@include('partials.public-page-head', [
    'eyebrow' => $service['category'].' · Trade Specification',
    'heading' => $service['title'],
    'lead' => $service['summary'],
])

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 lg:grid-cols-12 gap-8">
    <div class="lg:col-span-8 space-y-6">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs space-y-4">
            <h2 class="font-display text-2xl font-bold text-brand-deep">Core Scope &amp; Deliverables</h2>
            <ul class="space-y-3 text-sm text-charcoal">
                @foreach ($service['deliverables'] as $item)
                    <li class="flex items-start gap-3 rounded-xl border border-slate-100 bg-canvas p-4">
                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand text-xs font-bold text-white">&check;</span>
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h3 class="font-display text-lg font-bold text-charcoal">Request a Technical Proposal for {{ $service['title'] }}</h3>
                <p class="text-sm text-concrete">Submit site parameters and drawings with full confidentiality.</p>
            </div>
            <a href="{{ route('contact') }}" class="inline-flex min-h-[44px] shrink-0 items-center rounded-xl bg-brand px-5 text-sm font-bold text-white hover:bg-brand-deep">
                Start Enquiry &rarr;
            </a>
        </div>
    </div>

    <aside class="lg:col-span-4 space-y-3">
        <h2 class="text-xs font-bold uppercase tracking-wider text-concrete">All Edenville Services</h2>
        <div class="rounded-2xl border border-slate-200 bg-white divide-y divide-slate-100 overflow-hidden">
            @foreach ($allServices as $slug => $entry)
                <a href="{{ route('services.show', $slug) }}" class="block px-4 py-3 text-sm {{ $slug === $serviceSlug ? 'bg-mint font-bold text-brand-deep' : 'text-charcoal hover:bg-slate-50' }}">
                    {{ $entry['title'] }}
                </a>
            @endforeach
        </div>
    </aside>
</section>
@endsection
