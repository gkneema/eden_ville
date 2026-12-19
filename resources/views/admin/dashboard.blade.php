@extends('layouts.efios')

@section('content')
<div class="space-y-8">
    <section class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs efios-reveal">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-brand">Active Tenant Scope · {{ $activeOrg->slug }}</p>
                <h1 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-brand-deep">{{ $activeOrg->name }}</h1>
                <p class="mt-1 text-sm text-concrete">
                    Signed in as {{ $currentAdmin->name }} ({{ $currentAdmin->role }}) · Cryptographic audit chain:
                    <span class="font-bold {{ $chainStatus['valid'] ? 'text-emerald-700' : 'text-red-700' }}">
                        {{ $chainStatus['valid'] ? 'VERIFIED ('.$chainStatus['checked'].' events)' : 'BROKEN AT #'.$chainStatus['broken_id'] }}
                    </span>
                </p>
            </div>

            @if ($accessibleOrgs->count() > 1)
                <form method="POST" action="{{ route('admin.organizations.switch') }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <label for="switch-org-select" class="sr-only">Switch Active Organization</label>
                    <select id="switch-org-select" name="organization_id" class="min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 text-sm">
                        @foreach ($accessibleOrgs as $org)
                            <option value="{{ $org->id }}" @selected($org->id === $activeOrg->id)>{{ $org->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="min-h-[44px] rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-deep">
                        Switch Scope
                    </button>
                </form>
            @endif
        </div>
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

    <!-- Animated KPI Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs efios-reveal">
            <p class="text-xs font-semibold uppercase tracking-wider text-concrete">Active Members</p>
            <p class="mt-2 text-3xl font-bold text-brand tabular-nums" data-count-to="{{ $stats['active_members'] }}">{{ $stats['active_members'] }}</p>
            <p class="mt-1 text-xs text-concrete">Scoped org grants</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs efios-reveal efios-delay-1">
            <p class="text-xs font-semibold uppercase tracking-wider text-concrete">Clients</p>
            <p class="mt-2 text-3xl font-bold text-brand-deep tabular-nums" data-count-to="{{ $stats['clients'] }}">{{ $stats['clients'] }}</p>
            <p class="mt-1 text-xs text-concrete">Organization portfolio</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs efios-reveal efios-delay-2">
            <p class="text-xs font-semibold uppercase tracking-wider text-concrete">Projects</p>
            <p class="mt-2 text-3xl font-bold text-charcoal tabular-nums" data-count-to="{{ $stats['projects'] }}">{{ $stats['projects'] }}</p>
            <p class="mt-1 text-xs text-concrete">Tenant isolated</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs efios-reveal efios-delay-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-concrete">Audit Events</p>
            <p class="mt-2 text-3xl font-bold text-gold tabular-nums" data-count-to="{{ $stats['audit_events'] }}">{{ $stats['audit_events'] }}</p>
            <p class="mt-1 text-xs text-concrete">SHA-256 linked</p>
        </article>
        <article class="col-span-2 lg:col-span-1 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs efios-reveal">
            <p class="text-xs font-semibold uppercase tracking-wider text-concrete">Mail Outbox</p>
            <p class="mt-2 text-3xl font-bold text-brand tabular-nums" data-count-to="{{ $stats['outbox_pending'] }}">{{ $stats['outbox_pending'] }}</p>
            <p class="mt-1 text-xs text-concrete">Pending queued notices</p>
        </article>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-5">
            <h2 class="font-display text-xl font-bold text-brand-deep">Provision Client &amp; Project</h2>
            <form method="POST" action="{{ route('admin.clients.store') }}" class="rounded-2xl border border-slate-100 bg-slate-50 p-4 space-y-3">
                @csrf
                <h3 class="text-xs font-bold uppercase tracking-wider text-brand">New Organization Client</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div class="sm:col-span-2">
                        <label for="new-client-name" class="block text-xs font-semibold mb-1">Client Name *</label>
                        <input id="new-client-name" name="name" type="text" required placeholder="Kimathi Civil Holdings" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 text-sm">
                    </div>
                    <div>
                        <label for="new-client-country" class="block text-xs font-semibold mb-1">ISO Country *</label>
                        <input id="new-client-country" name="country_code" type="text" value="KE" maxlength="2" required class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 text-sm uppercase">
                    </div>
                </div>
                <button type="submit" class="min-h-[44px] rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-deep">
                    + Add Client
                </button>
            </form>

            <form method="POST" action="{{ route('admin.projects.store') }}" class="rounded-2xl border border-slate-100 bg-slate-50 p-4 space-y-3">
                @csrf
                <h3 class="text-xs font-bold uppercase tracking-wider text-brand">New Delivery Project</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label for="new-proj-code" class="block text-xs font-semibold mb-1">Project Code *</label>
                        <input id="new-proj-code" name="code" type="text" required placeholder="EDV-2026-002" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 text-sm uppercase">
                    </div>
                    <div>
                        <label for="new-proj-client" class="block text-xs font-semibold mb-1">Client (Optional)</label>
                        <select id="new-proj-client" name="client_id" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 text-sm">
                            <option value="">Internal / No Client</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}">{{ $client->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="new-proj-name" class="block text-xs font-semibold mb-1">Project Title *</label>
                        <input id="new-proj-name" name="name" type="text" required class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 text-sm">
                    </div>
                    <div>
                        <label for="new-proj-country" class="block text-xs font-semibold mb-1">ISO Country *</label>
                        <input id="new-proj-country" name="country_code" type="text" value="KE" maxlength="2" required class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 text-sm uppercase">
                    </div>
                </div>
                <button type="submit" class="min-h-[44px] rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-deep">
                    + Create Project
                </button>
            </form>
        </section>

        <section class="lg:col-span-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-display text-xl font-bold text-brand-deep">Recent Audit Activity</h2>
                <a href="{{ route('admin.audit.index') }}" class="text-xs font-bold text-brand hover:underline">View Full Chain &rarr;</a>
            </div>
            <div class="divide-y divide-slate-100 text-sm">
                @forelse ($recentAudits as $entry)
                    <div class="py-3 flex items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold text-charcoal">{{ $entry->action }}</p>
                            <p class="text-xs text-concrete">
                                {{ $entry->entity_type }} #{{ $entry->entity_id ?? '—' }} · {{ $entry->actor?->email ?? 'system' }}
                            </p>
                        </div>
                        <span class="text-[11px] font-mono text-concrete shrink-0">
                            {{ $entry->created_at?->setTimezone('Africa/Nairobi')->format('H:i') }} EAT
                        </span>
                    </div>
                @empty
                    <p class="text-sm text-concrete py-4">No audit events recorded for this organization yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
