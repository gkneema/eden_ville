@extends('layouts.efios')

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('portal.index') }}" class="text-xs font-bold text-brand hover:underline">&larr; Back to Project Portal</a>
        <div class="mt-2 rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
            <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                <span class="rounded-full bg-mint px-3 py-1 text-brand-deep">{{ $project->code }}</span>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-charcoal">{{ $project->status }}</span>
                <span class="text-concrete">{{ $project->organization->name }}</span>
            </div>
            <h1 class="mt-3 font-display text-2xl sm:text-3xl font-bold text-brand-deep">{{ $project->name }}</h1>
            <p class="mt-2 text-sm text-concrete">
                Location: {{ $project->location ?? 'Kenya' }} ({{ $project->country_code }})
                @if ($project->client)
                    · Client: {{ $project->client->name }}
                @endif
            </p>
            @if ($project->summary)
                <p class="mt-4 text-sm text-charcoal leading-relaxed">{{ $project->summary }}</p>
            @endif
        </div>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
        <h2 class="font-display text-xl font-bold text-brand-deep">Assigned Project Roster</h2>
        @if ($project->memberships->isEmpty())
            <p class="text-sm text-concrete">No external project-specific grants attached yet; authorized organization staff govern this project.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($project->memberships as $grant)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                        <div>
                            <p class="font-semibold text-charcoal">{{ $grant->user->name }}</p>
                            <p class="text-xs text-concrete">{{ $grant->user->email }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full bg-mint px-2.5 py-0.5 text-xs font-bold text-brand-deep">{{ $grant->project_role }}</span>
                            <span class="text-xs {{ $grant->is_active ? 'text-emerald-700' : 'text-red-700' }}">
                                {{ $grant->is_active ? 'Active' : 'Revoked' }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
        <h2 class="font-display text-xl font-bold text-brand-deep">Project Documents ({{ $projectDocuments->count() }})</h2>
        @if ($projectDocuments->isEmpty())
            <p class="text-sm text-concrete">No clean controlled documents accessible on this project under your current role.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($projectDocuments as $doc)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <div>
                            <p class="font-semibold text-charcoal">{{ $doc->doc_number }} rev {{ $doc->revision }} · {{ $doc->title }}</p>
                            <p class="text-xs text-concrete">{{ $doc->status }} / {{ $doc->approval_state }} · {{ $doc->classification }} · Scan: {{ $doc->scan_status }}</p>
                        </div>
                        <a href="{{ route('vault.documents.show', $doc) }}" class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-300 px-4 text-xs font-bold text-brand-deep hover:bg-slate-50">
                            Inspect / Download
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
