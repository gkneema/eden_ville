@extends('layouts.public')

@section('content')
@include('partials.public-page-head', [
    'eyebrow' => 'Operational Standards',
    'heading' => 'Quality, Safety &amp; Sustainability.',
    'lead' => 'Site HSE discipline, material traceability, and low-waste execution across all Kenyan construction sites.',
])

<section class="max-w-5xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 md:grid-cols-3 gap-5">
    <article class="rounded-2xl border border-slate-200 bg-white p-6 space-y-2">
        <h2 class="font-display text-lg font-bold text-brand-deep">Hold &amp; Witness Inspections</h2>
        <p class="text-sm text-concrete">Mandatory rebar, slump, concrete cube, pressure, and earthing sign-offs prior to pour or concealment.</p>
    </article>
    <article class="rounded-2xl border border-slate-200 bg-white p-6 space-y-2">
        <h2 class="font-display text-lg font-bold text-brand-deep">HSE Zero-Harm Induction</h2>
        <p class="text-sm text-concrete">Daily toolbox briefings, PPE enforcement, scaffold tagging, and incident near-miss registers on every active site.</p>
    </article>
    <article class="rounded-2xl border border-slate-200 bg-white p-6 space-y-2">
        <h2 class="font-display text-lg font-bold text-brand-deep">Resource Efficiency</h2>
        <p class="text-sm text-concrete">Rainwater retention, solar hybrid readiness, natural ventilation orientation, and accurate off-cut reduction.</p>
    </article>
</section>
@endsection
