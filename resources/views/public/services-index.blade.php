@extends('layouts.public')

@section('content')
@include('partials.public-page-head', [
    'eyebrow' => 'Capabilities Directory',
    'heading' => 'What We Build &amp; Engineer.',
    'lead' => 'Twelve integrated building, civil, structural, MEP, smart technology, and cost control services delivered across Kenya.',
])

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-12">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach ($services as $slug => $svc)
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs flex flex-col justify-between gap-4 efios-reveal">
                <div>
                    <span class="rounded-full bg-mint px-3 py-1 text-[11px] font-bold uppercase text-brand-deep">{{ $svc['category'] }}</span>
                    <h2 class="mt-3 font-display text-xl font-bold text-charcoal">{{ $svc['title'] }}</h2>
                    <p class="mt-2 text-sm text-concrete leading-relaxed">{{ $svc['summary'] }}</p>
                    <ul class="mt-4 space-y-1.5 text-xs text-slate-600 list-disc pl-4">
                        @foreach ($svc['deliverables'] as $deliv)
                            <li>{{ $deliv }}</li>
                        @endforeach
                    </ul>
                </div>
                <a href="{{ route('services.show', $slug) }}" class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 px-4 text-xs font-bold text-brand-deep hover:bg-slate-50">
                    Open Service Details
                </a>
            </article>
        @endforeach
    </div>
</section>
@endsection
