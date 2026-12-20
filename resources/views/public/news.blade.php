@extends('layouts.public')

@section('content')
@include('partials.public-page-head', [
    'eyebrow' => 'Construction & Infrastructure Feed',
    'heading' => 'Moderated Industry News.',
    'lead' => 'Curated Kenyan, African, and global construction intelligence approved by Edenville editors.',
])

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('news', ['region' => 'all']) }}" class="inline-flex min-h-[40px] items-center rounded-full border px-4 text-xs font-bold {{ $activeRegion === 'all' ? 'border-brand bg-brand text-white' : 'border-slate-300 bg-white text-charcoal' }}">
            All Regions
        </a>
        @foreach ($regions as $region)
            <a href="{{ route('news', ['region' => $region]) }}" class="inline-flex min-h-[40px] items-center rounded-full border px-4 text-xs font-bold uppercase {{ $activeRegion === $region ? 'border-brand bg-brand text-white' : 'border-slate-300 bg-white text-charcoal' }}">
                {{ str_replace('-', ' ', $region) }}
            </a>
        @endforeach
    </div>

    @if ($newsItems->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-concrete">
            No approved briefings found for this region filter yet.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($newsItems as $item)
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs flex flex-col justify-between gap-4 efios-reveal">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-gold">
                            {{ strtoupper(str_replace('-', ' ', $item->region)) }} · {{ $item->date_label ?? ($item->published_at?->format('F Y') ?? 'Recent') }}
                        </p>
                        <h2 class="mt-2 font-display text-lg font-bold text-charcoal">{{ $item->title }}</h2>
                        <p class="mt-2 text-sm text-concrete leading-relaxed">{{ $item->excerpt }}</p>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                        <span>{{ $item->source_name }}</span>
                        @if ($item->url)
                            <a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer" class="font-bold text-brand hover:underline">
                                Source &rarr;
                            </a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
