@extends('layouts.public')

@section('content')
@include('partials.public-page-head', [
    'eyebrow' => 'Project Initiation',
    'heading' => 'Start a Project With Edenville.',
    'lead' => 'Share your site location, building stage, and scope. Every enquiry receives a tracked reference and explicit privacy protection.',
])

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 lg:grid-cols-12 gap-8">
    <div class="lg:col-span-8">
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

        <form method="POST" action="{{ route('public.leads.store') }}" enctype="multipart/form-data" class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs space-y-5">
            @csrf
            <div class="sr-only" aria-hidden="true">
                <label for="lead-website">Website</label>
                <input id="lead-website" name="website" type="text" tabindex="-1" autocomplete="off">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="lead-category" class="block text-xs font-semibold mb-1.5">Client Category *</label>
                    <select id="lead-category" name="category" required class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="lead-name" class="block text-xs font-semibold mb-1.5">Full Name *</label>
                    <input id="lead-name" name="name" type="text" required autocomplete="name" value="{{ old('name') }}" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                </div>
                <div>
                    <label for="lead-company" class="block text-xs font-semibold mb-1.5">Company / Organization</label>
                    <input id="lead-company" name="company" type="text" autocomplete="organization" value="{{ old('company') }}" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                </div>
                <div>
                    <label for="lead-email" class="block text-xs font-semibold mb-1.5">Work / Personal Email *</label>
                    <input id="lead-email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                </div>
                <div>
                    <label for="lead-phone" class="block text-xs font-semibold mb-1.5">Phone</label>
                    <input id="lead-phone" name="phone" type="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="+254 7..." class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                </div>
                <div>
                    <label for="lead-location" class="block text-xs font-semibold mb-1.5">Site Location / County</label>
                    <input id="lead-location" name="location" type="text" value="{{ old('location') }}" placeholder="e.g. Westlands, Nairobi" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                </div>
                <div>
                    <label for="lead-type" class="block text-xs font-semibold mb-1.5">Project Sector *</label>
                    <select id="lead-type" name="project_type" required class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                        @foreach ($projectTypes as $type)
                            <option value="{{ $type }}" @selected(old('project_type') === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="lead-stage" class="block text-xs font-semibold mb-1.5">Current Project Stage *</label>
                    <select id="lead-stage" name="stage" required class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                        @foreach ($stages as $stage)
                            <option value="{{ $stage }}" @selected(old('stage') === $stage)>{{ $stage }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <p class="block text-xs font-semibold mb-2">Disciplines Needed</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                    @foreach ($services as $svc)
                        <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-2.5 py-2">
                            <input type="checkbox" name="services[]" value="{{ $svc['title'] }}" @checked(in_array($svc['title'], old('services', []), true)) class="rounded border-slate-300 text-brand">
                            <span>{{ $svc['title'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label for="lead-description" class="block text-xs font-semibold mb-1.5">Project Brief &amp; Scope *</label>
                <textarea id="lead-description" name="description" rows="4" required placeholder="Outline plot size, floors/m2, target timeline, and approval status..." class="w-full rounded-xl border border-slate-300 p-3 text-sm">{{ old('description') }}</textarea>
            </div>

            <div>
                <label for="lead-attachments" class="block text-xs font-semibold mb-1.5">Optional Drawings, BOQ, or Site Brief (.pdf, .dwg, .dxf, .xlsx, .docx, images)</label>
                <input id="lead-attachments" name="attachments[]" type="file" multiple class="w-full rounded-xl border border-slate-300 p-2 text-xs">
            </div>

            <label class="flex items-start gap-2.5 text-xs text-concrete">
                <input type="checkbox" name="consent" value="1" required class="mt-0.5 rounded border-slate-300 text-brand">
                <span>
                    I explicitly consent to {{ $company['legal_name'] }} storing and reviewing this project enquiry under the
                    <a href="{{ route('privacy-terms') }}#privacy" class="underline text-brand">Privacy Policy</a>.
                </span>
            </label>

            <button type="submit" class="inline-flex min-h-[48px] items-center rounded-xl bg-brand px-6 text-sm font-bold text-white hover:bg-brand-deep">
                Submit Project Enquiry
            </button>
        </form>
    </div>

    <aside class="lg:col-span-4 space-y-5">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 space-y-3">
            <h2 class="font-display text-lg font-bold text-brand-deep">Nairobi Head Office</h2>
            <p class="text-sm text-concrete">{{ $company['address_line1'] }}<br>{{ $company['address_line2'] }}</p>
            <p class="text-sm font-semibold text-charcoal">{{ $company['phone'] }}</p>
            <p class="text-sm"><a href="mailto:{{ $company['email'] }}" class="text-brand underline break-all">{{ $company['email'] }}</a></p>
        </div>
    </aside>
</section>
@endsection
