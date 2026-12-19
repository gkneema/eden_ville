@extends('layouts.public')

@section('content')
@include('partials.public-page-head', [
    'eyebrow' => 'Compliance & Governance · Version '.config('efios.privacy_version'),
    'heading' => 'Privacy Policy &amp; Terms of Service.',
    'lead' => 'Transparent disclosure aligned with Kenya\'s Data Protection Act, 2019 prior to formal legal sign-off.',
])

<section class="max-w-4xl mx-auto px-4 sm:px-6 py-12 space-y-10">
    <div id="privacy" class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs space-y-4">
        <h2 class="font-display text-2xl font-bold text-brand-deep">Privacy Policy</h2>
        <p class="text-sm text-concrete">Draft notice (<code class="font-mono text-xs text-charcoal">{{ config('efios.privacy_version') }}</code>) — subject to formal legal approval prior to enabling external AI or automated matching workflows.</p>
        <h3 class="font-display text-base font-bold text-charcoal pt-2">Information We Collect</h3>
        <p class="text-sm text-charcoal leading-relaxed">When you submit a project enquiry, quotation request, or career application, {{ $company['legal_name'] }} stores your contact details, project/role brief, explicit consent timestamp, and one-way HMAC-hashed IP rate metadata solely to process your request.</p>
        <h3 class="font-display text-base font-bold text-charcoal pt-2">Your Rights Under Kenya DPA 2019</h3>
        <p class="text-sm text-charcoal leading-relaxed">You hold the right to access, correct, object to processing, or request deletion of your personal data by emailing <a href="mailto:{{ $company['email'] }}" class="text-brand underline">{{ $company['email'] }}</a>.</p>
    </div>

    <div id="terms" class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs space-y-4">
        <h2 class="font-display text-2xl font-bold text-brand-deep">Terms of Service</h2>
        <p class="text-sm text-charcoal leading-relaxed">All technical descriptions, BOQ checklists, and quote catalog selections are indicative and do not constitute a binding construction contract until executed formally in writing by {{ $company['legal_name'] }}. Governed by the laws of the Republic of Kenya.</p>
    </div>
</section>
@endsection
