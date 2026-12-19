@extends('layouts.public')

@section('content')
@include('partials.public-page-head', [
    'eyebrow' => 'Methodology & Briefings',
    'heading' => 'Engineering Insights.',
    'lead' => 'Practical notes on Kenyan foundation engineering, reinforced concrete QA/QC, quantity verification, and cost governance.',
])

<section class="max-w-5xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 md:grid-cols-2 gap-6">
    <article class="rounded-3xl border border-slate-200 bg-white p-6 space-y-2">
        <p class="text-xs font-bold uppercase text-gold">Commercial Controls</p>
        <h2 class="font-display text-xl font-bold text-charcoal">Why BOQ Take-Off Traceability Prevents Mid-Project Cost Drift</h2>
        <p class="text-sm text-concrete leading-relaxed">Linking every bill quantity directly to calibrated drawing take-off measurements allows owners and QS teams to audit variations cleanly against baseline assumptions.</p>
    </article>
    <article class="rounded-3xl border border-slate-200 bg-white p-6 space-y-2">
        <p class="text-xs font-bold uppercase text-gold">Quality Assurance</p>
        <h2 class="font-display text-xl font-bold text-charcoal">Separating Design Preparation From FOR CONSTRUCTION Sign-Off</h2>
        <p class="text-sm text-concrete leading-relaxed">Independent verification before releasing structural details to site drastically reduces rework, wasted reinforcement, and schedule claims.</p>
    </article>
</section>
@endsection
