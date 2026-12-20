@extends('layouts.public')

@section('content')
@include('partials.public-page-head', [
    'eyebrow' => 'Join Edenville',
    'heading' => 'Careers in Engineering & Construction.',
    'lead' => 'Apply directly to join our civil, structural, quantity surveying, project management, or site operations teams in Kenya.',
])

<section class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    @if (session('status'))
        <div class="mb-6 rounded-2xl border border-emerald-200 bg-mint px-5 py-4 text-sm font-semibold text-brand-deep" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('public.applications.store') }}" enctype="multipart/form-data" class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs space-y-5">
        @csrf
        <div class="sr-only" aria-hidden="true">
            <label for="app-website">Leave empty</label>
            <input id="app-website" name="website" type="text" tabindex="-1" autocomplete="off">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="app-name" class="block text-xs font-semibold mb-1.5">Full Name *</label>
                <input id="app-name" name="name" type="text" required autocomplete="name" value="{{ old('name') }}" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div>
                <label for="app-email" class="block text-xs font-semibold mb-1.5">Email Address *</label>
                <input id="app-email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div>
                <label for="app-phone" class="block text-xs font-semibold mb-1.5">Phone Number</label>
                <input id="app-phone" name="phone" type="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="+254 7..." class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div>
                <label for="app-area" class="block text-xs font-semibold mb-1.5">Practice Area *</label>
                <select id="app-area" name="area" required class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                    @foreach ($careerAreas as $area)
                        <option value="{{ $area }}" @selected(old('area') === $area)>{{ $area }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="app-cover" class="block text-xs font-semibold mb-1.5">Experience Summary &amp; Cover Note *</label>
            <textarea id="app-cover" name="cover_note" rows="5" required placeholder="Briefly outline your qualifications, EBK/IQSK/BORAQS standing if applicable, and recent project roles..." class="w-full rounded-xl border border-slate-300 p-3 text-sm">{{ old('cover_note') }}</textarea>
        </div>

        <div>
            <label for="app-attachments" class="block text-xs font-semibold mb-1.5">Optional CV / Practicing Certificate (.pdf, .docx)</label>
            <input id="app-attachments" name="attachments[]" type="file" multiple class="w-full rounded-xl border border-slate-300 p-2 text-xs">
        </div>

        <label class="flex items-start gap-2.5 text-xs text-concrete">
            <input type="checkbox" name="consent" value="1" required class="mt-0.5 rounded border-slate-300 text-brand">
            <span>
                I consent to {{ $company['legal_name'] }} processing my application details under the
                <a href="{{ route('privacy-terms') }}#privacy" class="underline text-brand">Privacy Policy</a> (Kenya Data Protection Act, 2019).
            </span>
        </label>

        <button type="submit" class="inline-flex min-h-[48px] items-center rounded-xl bg-brand px-6 text-sm font-bold text-white hover:bg-brand-deep">
            Submit Career Application
        </button>
    </form>
</section>
@endsection
