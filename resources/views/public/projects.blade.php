@extends('layouts.public')

@section('content')
@include('partials.public-page-head', [
    'eyebrow' => 'Portfolio & Execution',
    'heading' => 'Projects &amp; Case Studies.',
    'lead' => 'Representative commercial, residential, industrial, and retrofit infrastructure packages executed across Kenya.',
])

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 md:grid-cols-2 gap-6">
    @foreach ($projects as $project)
        <article class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs space-y-3 efios-reveal">
            <div class="flex items-center justify-between text-xs font-bold">
                <span class="rounded-full bg-mint px-3 py-1 text-brand-deep">{{ $project['sector'] }}</span>
                <span class="font-mono text-concrete">{{ $project['code'] }}</span>
            </div>
            <h2 class="font-display text-2xl font-bold text-charcoal">{{ $project['title'] }}</h2>
            <p class="text-sm font-semibold text-brand">{{ $project['location'] }}</p>
            <p class="text-sm text-concrete leading-relaxed">{{ $project['scope'] }}</p>
        </article>
    @endforeach
</section>
@endsection
