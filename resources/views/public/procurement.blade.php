@extends('layouts.public')

@section('content')
@include('partials.public-page-head', [
    'eyebrow' => 'Tenders & Supply Chain',
    'heading' => 'Procurement &amp; Prequalification.',
    'lead' => 'Structured onboarding for Kenyan specialist subcontractors, material suppliers, and institutional tender invitations.',
])

<section class="max-w-5xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 md:grid-cols-2 gap-6">
    <article class="rounded-3xl border border-slate-200 bg-white p-6 space-y-3">
        <h2 class="font-display text-xl font-bold text-brand-deep">Supplier Prequalification Standards</h2>
        <ul class="space-y-2 text-sm text-concrete list-disc pl-5">
            <li>Certificate of Incorporation &amp; valid KRA Tax Compliance Certificate</li>
            <li>NCA category registration where applicable to trade execution</li>
            <li>Verifiable material mill/batch test certificates (KEBS / BS standards)</li>
        </ul>
    </article>
    <article class="rounded-3xl border border-slate-200 bg-white p-6 space-y-3">
        <h2 class="font-display text-xl font-bold text-brand-deep">Tender &amp; RFQ Inquiries</h2>
        <p class="text-sm text-concrete leading-relaxed">Institutional procurement officers and developers can request our capability profile or lodge formal RFQ enquiries directly through our intake workflow.</p>
        <a href="{{ route('contact') }}" class="inline-flex min-h-[44px] items-center rounded-xl bg-brand px-5 text-xs font-bold text-white">Submit Procurement Enquiry</a>
    </article>
</section>
@endsection
