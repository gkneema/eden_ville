@extends('layouts.public')

@section('content')
@include('partials.public-page-head', [
    'eyebrow' => 'Corporate Profile',
    'heading' => 'Engineering Discipline With Clear Accountability.',
    'lead' => 'Edenville Constructions Limited is an integrated Kenyan construction, civil infrastructure, and engineering delivery company.',
])

<section class="max-w-5xl mx-auto px-4 sm:px-6 py-12 space-y-8">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <article class="rounded-2xl border border-slate-200 bg-white p-6 space-y-2">
            <h2 class="font-display text-lg font-bold text-brand-deep">Accountable Delivery</h2>
            <p class="text-sm text-concrete leading-relaxed">Every drawing revision, site instruction, inspection, and cost variation maps to an identified owner and audit history.</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-6 space-y-2">
            <h2 class="font-display text-lg font-bold text-brand-deep">Verified Engineering</h2>
            <p class="text-sm text-concrete leading-relaxed">Design assumptions and quantity take-offs stay separated from final construction release under four-eyes professional checks.</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-6 space-y-2">
            <h2 class="font-display text-lg font-bold text-brand-deep">Registered Kenyan Entity</h2>
            <p class="text-sm text-concrete leading-relaxed">{{ $company['address_line1'] }} · {{ $company['address_line2'] }}.</p>
        </article>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-charcoal font-medium">Review our technical checklists or initiate a tender/design-build enquiry directly.</p>
        <div class="flex gap-3">
            <a href="{{ route('library') }}" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 px-4 text-xs font-bold text-charcoal">Technical Library</a>
            <a href="{{ route('contact') }}" class="inline-flex min-h-[44px] items-center rounded-xl bg-brand px-5 text-xs font-bold text-white">Contact Team</a>
        </div>
    </div>
</section>
@endsection
