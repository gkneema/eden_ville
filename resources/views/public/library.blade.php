@extends('layouts.public')

@section('content')
@include('partials.public-page-head', [
    'eyebrow' => 'Pre-Construction Governance',
    'heading' => 'Technical Library & Checklists.',
    'lead' => 'Practical PDF checklists prepared for Kenyan property owners, project managers, and tender teams before mobilization.',
])

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 md:grid-cols-3 gap-6">
    @foreach ($documents as $doc)
        <article class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs flex flex-col justify-between gap-5 efios-reveal">
            <div>
                <span class="rounded-full bg-mint px-2.5 py-0.5 font-mono text-[11px] font-bold text-brand-deep">{{ $doc['code'] }}</span>
                <h2 class="mt-3 font-display text-xl font-bold text-charcoal">{{ $doc['title'] }}</h2>
                <p class="mt-2 text-sm text-concrete leading-relaxed">{{ $doc['description'] }}</p>
            </div>
            <a href="{{ route('library.download', $doc['slug']) }}" download class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-deep">
                Download PDF Checklist
            </a>
        </article>
    @endforeach
</section>

@if (isset($releasedDocuments) && $releasedDocuments->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-12 space-y-5">
    <div>
        <p class="text-xs font-bold uppercase tracking-wider text-gold">Controlled FOR CONSTRUCTION Public Releases</p>
        <h2 class="mt-1 font-display text-2xl font-bold text-brand-deep">Released Public Specification Documents</h2>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach ($releasedDocuments as $doc)
            <article class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs flex flex-col justify-between gap-4">
                <div>
                    <span class="rounded-full bg-mint px-2.5 py-0.5 font-mono text-[11px] font-bold text-brand-deep">{{ $doc->doc_number }} rev {{ $doc->revision }}</span>
                    <h3 class="mt-3 font-display text-lg font-bold text-charcoal">{{ $doc->title }}</h3>
                    @if ($doc->description)
                        <p class="mt-2 text-sm text-concrete leading-relaxed">{{ $doc->description }}</p>
                    @endif
                </div>
                <a href="{{ route('library.released.download', $doc) }}" class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 px-4 text-xs font-bold text-brand-deep hover:bg-slate-50">
                    Download Verified PDF/Spec
                </a>
            </article>
        @endforeach
    </div>
</section>
@endif
@endsection
