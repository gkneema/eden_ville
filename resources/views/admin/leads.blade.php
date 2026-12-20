@extends('layouts.efios')

@section('content')
<div class="space-y-8">
    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
        <p class="text-xs font-bold uppercase tracking-wider text-brand">Customer Relationship Pipeline · {{ $activeOrg->name }}</p>
        <h1 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-brand-deep">Enquiries, Quote Requests &amp; Career Applications</h1>
        <p class="mt-1 text-sm text-concrete">Tenant-isolated intake queue. Only active internal administrators and staff inside this organization can assign leads or moderate status.</p>
    </section>

    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-mint px-4 py-3 text-sm font-medium text-brand-deep" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('admin.leads.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        <div class="sm:col-span-2">
            <label for="lead-q" class="block text-xs font-semibold mb-1">Search Reference, Name, Email or Company</label>
            <input id="lead-q" name="q" type="search" value="{{ $filters['q'] }}" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
        </div>
        <div>
            <label for="lead-status" class="block text-xs font-semibold mb-1">Status</label>
            <select id="lead-status" name="status" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                <option value="">All Statuses</option>
                @foreach ($leadStatuses as $st)
                    <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 min-h-[44px] rounded-xl bg-brand px-4 text-xs font-bold text-white">Filter</button>
            <a href="{{ route('admin.leads.index') }}" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 px-3 text-xs font-semibold">Reset</a>
        </div>
    </form>

    <!-- Project & Shop Leads -->
    <section class="rounded-3xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="font-display text-lg font-bold text-brand-deep">Project &amp; Quote Enquiries ({{ $leads->total() }})</h2>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($leads as $lead)
                <article class="p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full bg-mint px-2.5 py-0.5 font-mono font-bold text-brand-deep">{{ $lead->ref }}</span>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-semibold text-charcoal">{{ $lead->category }}</span>
                            <span class="text-concrete">{{ $lead->project_type ?? 'Catalog' }} · {{ $lead->stage ?? $lead->source }}</span>
                        </div>
                        <span class="text-xs text-concrete">
                            Consent verified ({{ $lead->consent_version }}) · {{ $lead->created_at?->setTimezone('Africa/Nairobi')->format('Y-m-d H:i') }} EAT
                        </span>
                    </div>

                    <div>
                        <p class="font-semibold text-charcoal">
                            {{ $lead->name }}
                            @if ($lead->company)
                                <span class="font-normal text-concrete">· {{ $lead->company }}</span>
                            @endif
                        </p>
                        <p class="text-xs text-concrete">{{ $lead->email }} @if ($lead->phone) · {{ $lead->phone }} @endif @if ($lead->location) · {{ $lead->location }} @endif</p>
                        <p class="mt-2 text-sm text-charcoal">{{ $lead->description }}</p>
                        @if ($lead->itemsList() !== [])
                            <p class="mt-1 text-xs font-semibold text-brand">Requested Items: {{ implode(', ', $lead->itemsList()) }}</p>
                        @endif
                        @php $atts = $leadAttachments->get($lead->id, collect()); @endphp
                        @if ($atts->isNotEmpty())
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($atts as $att)
                                    <div class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs">
                                        <span class="font-medium text-charcoal">{{ $att->original_name }}</span>
                                        <span class="font-mono text-[10px] font-bold {{ $att->scan_status === 'CLEAN' ? 'text-emerald-700' : 'text-amber-700' }}">{{ $att->scan_status }}</span>
                                        @if ($att->scan_status === 'CLEAN')
                                            <a href="{{ route('admin.attachments.download', $att) }}" class="font-bold text-brand hover:underline">Download</a>
                                        @endif
                                        <form method="POST" action="{{ route('admin.attachments.scan', $att) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-[11px] font-semibold text-concrete hover:text-charcoal">Rescan</button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.leads.update', $lead) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 items-end pt-2 border-t border-slate-100">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="st-{{ $lead->id }}" class="block text-[11px] font-semibold text-concrete mb-1">Pipeline Status</label>
                            <select id="st-{{ $lead->id }}" name="status" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-2 text-xs">
                                @foreach ($leadStatuses as $st)
                                    <option value="{{ $st }}" @selected($lead->status === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="as-{{ $lead->id }}" class="block text-[11px] font-semibold text-concrete mb-1">Assigned Owner</label>
                            <select id="as-{{ $lead->id }}" name="assigned_to" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-2 text-xs">
                                <option value="">Unassigned</option>
                                @foreach ($internalAssignees as $staff)
                                    <option value="{{ $staff->id }}" @selected((int) $lead->assigned_to === $staff->id)>{{ $staff->name }} ({{ $staff->role }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="fu-{{ $lead->id }}" class="block text-[11px] font-semibold text-concrete mb-1">Follow-Up Date</label>
                            <input id="fu-{{ $lead->id }}" name="follow_up_date" type="date" value="{{ $lead->follow_up_date?->format('Y-m-d') }}" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-2 text-xs">
                        </div>
                        <div>
                            <label for="nt-{{ $lead->id }}" class="block text-[11px] font-semibold text-concrete mb-1">Notes</label>
                            <input id="nt-{{ $lead->id }}" name="notes" type="text" value="{{ $lead->notes }}" placeholder="Internal status note" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-2.5 text-xs">
                        </div>
                        <button type="submit" class="min-h-[40px] rounded-lg bg-brand px-3 text-xs font-bold text-white hover:bg-brand-deep">
                            Save Lead
                        </button>
                    </form>
                </article>
            @empty
                <p class="p-8 text-center text-sm text-concrete">No enquiries captured yet.</p>
            @endforelse
        </div>

        @if ($leads->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $leads->links() }}
            </div>
        @endif
    </section>

    <!-- Career Applications -->
    <section class="rounded-3xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="font-display text-lg font-bold text-brand-deep">Career Applications ({{ $applications->count() }})</h2>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($applications as $app)
                <article class="p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="rounded-full bg-mint px-2.5 py-0.5 font-mono font-bold text-brand-deep">{{ $app->ref }}</span>
                            <span class="font-bold text-charcoal">{{ $app->area }}</span>
                        </div>
                        <span class="text-concrete">{{ $app->created_at?->setTimezone('Africa/Nairobi')->format('Y-m-d H:i') }} EAT</span>
                    </div>
                    <p class="text-sm font-semibold text-charcoal">{{ $app->name }} · <span class="font-normal text-concrete">{{ $app->email }}</span></p>
                    <p class="text-sm text-slate-600">{{ $app->cover_note }}</p>
                    @php $appAtts = $appAttachments->get($app->id, collect()); @endphp
                    @if ($appAtts->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            @foreach ($appAtts as $att)
                                <div class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs">
                                    <span class="font-medium text-charcoal">{{ $att->original_name }}</span>
                                    <span class="font-mono text-[10px] font-bold {{ $att->scan_status === 'CLEAN' ? 'text-emerald-700' : 'text-amber-700' }}">{{ $att->scan_status }}</span>
                                    @if ($att->scan_status === 'CLEAN')
                                        <a href="{{ route('admin.attachments.download', $att) }}" class="font-bold text-brand hover:underline">Download</a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <form method="POST" action="{{ route('admin.applications.update', $app) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 items-end">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="app-st-{{ $app->id }}" class="block text-[11px] font-semibold text-concrete mb-1">Stage</label>
                            <select id="app-st-{{ $app->id }}" name="status" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-2 text-xs">
                                @foreach ($appStatuses as $st)
                                    <option value="{{ $st }}" @selected($app->status === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="app-nt-{{ $app->id }}" class="block text-[11px] font-semibold text-concrete mb-1">Review Notes</label>
                            <input id="app-nt-{{ $app->id }}" name="notes" type="text" value="{{ $app->notes }}" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-2.5 text-xs">
                        </div>
                        <button type="submit" class="min-h-[40px] rounded-lg bg-brand px-3 text-xs font-bold text-white">Update Application</button>
                    </form>
                </article>
            @empty
                <p class="p-8 text-center text-sm text-concrete">No career applications submitted yet.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
