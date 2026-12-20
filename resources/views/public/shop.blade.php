@extends('layouts.public')

@section('content')
@include('partials.public-page-head', [
    'eyebrow' => 'Packages & Material Estimates',
    'heading' => 'House Packages & Building Materials.',
    'lead' => 'Select turnkey house packages or certified Kenyan building materials to compile an official quotation request — no card or automated charge occurs here.',
])

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-6">
    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-mint px-5 py-4 text-sm font-semibold text-brand-deep" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('public.quotes.store') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        @csrf
        <div class="sr-only" aria-hidden="true">
            <label for="shop-website">Website</label>
            <input id="shop-website" name="website" type="text" tabindex="-1" autocomplete="off">
        </div>

        <div class="lg:col-span-8 grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($catalog as $item)
                <label for="item-{{ $item['id'] }}" class="cursor-pointer rounded-2xl border border-slate-200 bg-white p-5 shadow-xs flex flex-col justify-between gap-3 hover:border-brand transition">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-gold">{{ $item['group'] }}</span>
                            <input id="item-{{ $item['id'] }}" data-quote-checkbox type="checkbox" name="item_ids[]" value="{{ $item['id'] }}" @checked(in_array($item['id'], old('item_ids', []), true)) class="h-5 w-5 rounded border-slate-300 text-brand">
                        </div>
                        <h2 class="mt-2 font-display text-lg font-bold text-charcoal">{{ $item['name'] }}</h2>
                        <p class="mt-1.5 text-sm text-concrete leading-relaxed">{{ $item['summary'] }}</p>
                    </div>
                    <p class="text-xs font-bold text-brand pt-2 border-t border-slate-100">{{ $item['price_label'] }}</p>
                </label>
            @endforeach
        </div>

        <aside class="lg:col-span-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-xl font-bold text-brand-deep">Request Quote</h2>
                <span class="rounded-full bg-mint px-3 py-1 text-xs font-bold text-brand-deep">
                    <span id="edv-quote-selected-count">0</span> selected
                </span>
            </div>

            <div>
                <label for="quote-name" class="block text-xs font-semibold mb-1">Your Name *</label>
                <input id="quote-name" name="name" type="text" required autocomplete="name" value="{{ old('name') }}" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div>
                <label for="quote-email" class="block text-xs font-semibold mb-1">Email *</label>
                <input id="quote-email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div>
                <label for="quote-phone" class="block text-xs font-semibold mb-1">Phone / WhatsApp</label>
                <input id="quote-phone" name="phone" type="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="+254 7..." class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div>
                <label for="quote-notes" class="block text-xs font-semibold mb-1">Delivery County &amp; Quantities</label>
                <textarea id="quote-notes" name="notes" rows="3" class="w-full rounded-xl border border-slate-300 p-3 text-sm">{{ old('notes') }}</textarea>
            </div>

            <label class="flex items-start gap-2 text-xs text-concrete">
                <input type="checkbox" name="consent" value="1" required class="mt-0.5 rounded border-slate-300 text-brand">
                <span>I agree to the <a href="{{ route('privacy-terms') }}#privacy" class="underline text-brand">Privacy Policy</a>.</span>
            </label>

            <button type="submit" class="w-full min-h-[46px] rounded-xl bg-brand px-4 text-sm font-bold text-white hover:bg-brand-deep">
                Submit Quote Request
            </button>
        </aside>
    </form>
</section>
@endsection
