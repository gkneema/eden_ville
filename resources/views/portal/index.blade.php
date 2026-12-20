@extends('layouts.efios')

@section('content')
<div class="space-y-8">
    <section class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs efios-reveal">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-brand">Authenticated Workspace</p>
                <h1 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-brand-deep">
                    Welcome, {{ $user->name }}
                </h1>
                <p class="mt-1 text-sm text-concrete">
                    Account Role: <span class="font-semibold text-charcoal">{{ $user->role }}</span>
                    @if ($activeOrg)
                        · Active Organization: <span class="font-semibold text-charcoal">{{ $activeOrg->name }}</span>
                    @endif
                </p>
            </div>
            @if ($isOrgAdmin)
                <a href="{{ route('admin.dashboard') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand px-5 text-sm font-bold text-white hover:bg-brand-deep transition">
                    Open Admin Console &rarr;
                </a>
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

    <section class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-display text-xl font-bold text-brand-deep">Accessible Projects ({{ $projects->count() }})</h2>
        </div>

        @if ($projects->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-concrete">
                No active organization or project grants currently unlock projects for your account.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($projects as $idx => $project)
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs flex flex-col justify-between gap-4 efios-reveal {{ 'efios-delay-'.($idx % 3) }}">
                        <div>
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="rounded-full bg-mint px-2.5 py-0.5 font-bold text-brand-deep">{{ $project->code }}</span>
                                <span class="font-semibold text-concrete">{{ $project->country_code }} · {{ $project->status }}</span>
                            </div>
                            <h3 class="mt-3 font-display text-lg font-bold text-charcoal">{{ $project->name }}</h3>
                            <p class="mt-1 text-xs text-concrete">
                                {{ $project->organization->name }}
                                @if ($project->client)
                                    · {{ $project->client->name }}
                                @endif
                            </p>
                            @if ($project->summary)
                                <p class="mt-2.5 text-sm text-slate-600 line-clamp-2">{{ $project->summary }}</p>
                            @endif
                        </div>
                        <a href="{{ route('portal.projects.show', $project) }}" class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 px-4 text-xs font-bold text-brand-deep hover:bg-slate-50 transition">
                            Open Project Brief
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    @if ($reviewQueue->isNotEmpty())
        <section class="rounded-2xl border border-amber-200 bg-white p-6 shadow-xs space-y-4">
            <h2 class="font-display text-xl font-bold text-brand-deep">Assigned Document Review Queue ({{ $reviewQueue->count() }})</h2>
            <div class="divide-y divide-slate-100">
                @foreach ($reviewQueue as $doc)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <div>
                            <p class="font-semibold text-charcoal">{{ $doc->doc_number }} rev {{ $doc->revision }} · {{ $doc->title }}</p>
                            <p class="text-xs text-concrete">
                                {{ $doc->project?->code ?? 'Organization' }} · Status: {{ $doc->approval_state }} · Uploaded by {{ $doc->uploader?->name ?? 'Staff' }}
                            </p>
                        </div>
                        <a href="{{ route('vault.documents.show', $doc) }}" class="inline-flex min-h-[40px] items-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-deep">
                            Open Review Workflow
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
        <h2 class="font-display text-xl font-bold text-brand-deep">Accessible Controlled Documents ({{ $accessibleDocuments->count() }})</h2>
        @if ($accessibleDocuments->isEmpty())
            <p class="text-sm text-concrete">No released clean documents match your current role and project scope yet.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($accessibleDocuments as $doc)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <div>
                            <p class="font-semibold text-charcoal">{{ $doc->doc_number }} rev {{ $doc->revision }} · {{ $doc->title }}</p>
                            <p class="text-xs text-concrete">
                                {{ $doc->project?->code ?? 'Organization' }} · {{ $doc->status }} ({{ $doc->classification }}) · {{ $doc->original_name }}
                            </p>
                        </div>
                        <a href="{{ route('vault.documents.download', $doc) }}" class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-300 px-4 text-xs font-bold text-brand-deep hover:bg-slate-50">
                            Download Verified Copy
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <h2 class="font-display text-xl font-bold text-brand-deep">Organization Memberships</h2>
            @if ($orgMemberships->isEmpty())
                <p class="text-sm text-concrete">No direct organization-level grants attached (external project-scoped access).</p>
            @else
                <div class="space-y-2.5">
                    @foreach ($orgMemberships as $membership)
                        <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 px-4 py-3 text-sm">
                            <div>
                                <p class="font-semibold text-charcoal">{{ $membership->organization->name }}</p>
                                <p class="text-xs text-concrete">{{ $membership->organization->slug }}</p>
                            </div>
                            <span class="rounded-full bg-brand px-3 py-1 text-xs font-bold text-white">
                                {{ $membership->organization_role }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <div>
                <h2 class="font-display text-xl font-bold text-brand-deep">Rotate Account Password</h2>
                <p class="mt-1 text-xs text-concrete">Changing your password immediately revokes all active server sessions and requires fresh sign-in.</p>
            </div>
            <form method="POST" action="{{ route('account.password') }}" class="space-y-3">
                @csrf
                <div>
                    <label for="portal-current-password" class="block text-xs font-semibold text-charcoal mb-1">Current Password</label>
                    <input id="portal-current-password" name="current_password" type="password" required autocomplete="current-password" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                </div>
                <div>
                    <label for="portal-new-password" class="block text-xs font-semibold text-charcoal mb-1">New Password (10+ chars, upper/lower/number)</label>
                    <input id="portal-new-password" name="password" type="password" required autocomplete="new-password" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                </div>
                <div>
                    <label for="portal-confirm-password" class="block text-xs font-semibold text-charcoal mb-1">Confirm New Password</label>
                    <input id="portal-confirm-password" name="password_confirmation" type="password" required autocomplete="new-password" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                </div>
                <button type="submit" class="inline-flex min-h-[44px] items-center rounded-xl bg-brand px-5 text-sm font-bold text-white hover:bg-brand-deep">
                    Update Password &amp; Revoke Sessions
                </button>
            </form>
        </section>
    </div>
</div>
@endsection
