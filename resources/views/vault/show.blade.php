@extends('layouts.efios')

@section('content')
@php
    $isInternal = in_array($currentAdmin->role, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_STAFF], true);
@endphp

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <a href="{{ $isInternal ? route('admin.documents.index') : route('portal.index') }}" class="text-xs font-bold text-brand hover:underline">
                &larr; Back to {{ $isInternal ? 'Controlled Vault' : 'Project Portal' }}
            </a>
            <h1 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-brand-deep">
                {{ $document->doc_number }} rev {{ $document->revision }} · {{ $document->title }}
            </h1>
            <p class="mt-1 text-xs text-concrete">
                {{ $document->organization->name }}
                @if ($document->project)
                    · {{ $document->project->code }} ({{ $document->project->name }})
                @endif
                · SHA-256: <code class="font-mono text-charcoal">{{ substr($document->sha256, 0, 18) }}&hellip;</code>
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($canDownload)
                <a href="{{ route('vault.documents.download', $document) }}" class="inline-flex min-h-[44px] items-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-deep">
                    Download Verified Copy
                </a>
            @elseif ($canReviewDownload)
                <a href="{{ route('vault.documents.review-download', $document) }}" class="inline-flex min-h-[44px] items-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-deep">
                    Download Assigned Review Copy
                </a>
            @endif
        </div>
    </div>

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

    <!-- Control Summary Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-bold uppercase text-concrete">Lifecycle State</p>
            <p class="mt-1 font-display text-lg font-bold text-brand-deep">{{ $document->status }}</p>
            <p class="text-xs text-concrete">Approval: {{ $document->approval_state }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-bold uppercase text-concrete">Malware Scan</p>
            <p class="mt-1 font-display text-lg font-bold {{ $document->scan_status === 'CLEAN' ? 'text-emerald-700' : 'text-amber-700' }}">{{ $document->scan_status }}</p>
            <p class="text-xs text-concrete">{{ $document->original_name }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-bold uppercase text-concrete">Classification &amp; Access</p>
            <p class="mt-1 font-display text-lg font-bold text-charcoal">{{ $document->classification }}</p>
            <p class="text-xs text-concrete">Boundary: {{ $document->access_level }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-bold uppercase text-concrete">Four-Eyes Custody</p>
            <p class="mt-1 text-xs text-charcoal">Up: {{ $document->uploader?->name ?? '—' }}</p>
            <p class="text-xs text-charcoal">Rev/App: {{ $document->reviewer?->name ?? 'Unassigned' }}</p>
            <p class="text-xs text-charcoal">Rel: {{ $document->releaser?->name ?? '—' }}</p>
        </article>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Workflow Actions -->
        <section class="lg:col-span-6 space-y-4">
            @if ($isInternal)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
                    <h2 class="font-display text-lg font-bold text-brand-deep">Custody &amp; Malware Verification</h2>
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('admin.documents.scan', $document) }}">
                            @csrf
                            <button type="submit" class="min-h-[40px] rounded-xl border border-slate-300 px-4 text-xs font-bold text-charcoal hover:bg-slate-50">
                                Run Malware Scan
                            </button>
                        </form>
                        @if (in_array($document->approval_state, ['DRAFT', 'CHANGES_REQUIRED'], true))
                            <form method="POST" action="{{ route('admin.documents.submit', $document) }}">
                                @csrf
                                <button type="submit" class="min-h-[40px] rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-deep">
                                    Submit for Independent Review
                                </button>
                            </form>
                        @endif
                    </div>

                    @if ($document->approval_state === 'SUBMITTED' && $eligibleReviewers->isNotEmpty())
                        <form method="POST" action="{{ route('admin.documents.assign-reviewer', $document) }}" class="pt-3 border-t border-slate-100 flex flex-wrap gap-2 items-end">
                            @csrf
                            <div class="flex-1 min-w-[200px]">
                                <label for="assign-rev-user" class="block text-xs font-semibold mb-1">Assign Independent Reviewer (excludes uploader)</label>
                                <select id="assign-rev-user" name="reviewer_user_id" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-2.5 text-xs">
                                    @foreach ($eligibleReviewers as $cand)
                                        <option value="{{ $cand->id }}" @selected((int) $document->review_user_id === $cand->id)>{{ $cand->name }} ({{ $cand->role }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="min-h-[40px] rounded-lg bg-brand px-4 text-xs font-bold text-white">Assign Reviewer</button>
                        </form>
                    @endif
                </div>
            @endif

            @if ($document->approval_state === 'SUBMITTED' && (int) $document->uploaded_by !== (int) $currentAdmin->id)
                <form method="POST" action="{{ route('vault.documents.start-review', $document) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
                    @csrf
                    <h2 class="font-display text-lg font-bold text-brand-deep">Start Technical Review</h2>
                    <p class="text-xs text-concrete">Locks review custody onto your account prior to formal approval or change request.</p>
                    <button type="submit" class="min-h-[44px] rounded-xl bg-brand px-5 text-xs font-bold text-white hover:bg-brand-deep">
                        Claim &amp; Start Review
                    </button>
                </form>
            @endif

            @if ($document->approval_state === 'IN_REVIEW' && (int) $document->review_user_id === (int) $currentAdmin->id)
                <form method="POST" action="{{ route('vault.documents.decision', $document) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
                    @csrf
                    <h2 class="font-display text-lg font-bold text-brand-deep">Record Independent Review Decision</h2>
                    <div>
                        <label for="rev-decision" class="block text-xs font-semibold mb-1">Decision *</label>
                        <select id="rev-decision" name="decision" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-3 text-xs">
                            <option value="APPROVE">APPROVE (Ready for Independent Release)</option>
                            <option value="REQUEST_CHANGES">REQUEST CHANGES (Return to Draft Custody)</option>
                            <option value="REJECT">REJECT</option>
                        </select>
                    </div>
                    <div>
                        <label for="rev-comments" class="block text-xs font-semibold mb-1">Review Notes</label>
                        <textarea id="rev-comments" name="comments" rows="2" class="w-full rounded-lg border border-slate-300 p-2.5 text-xs"></textarea>
                    </div>
                    <button type="submit" class="min-h-[44px] rounded-xl bg-brand px-5 text-xs font-bold text-white">Submit Review Decision</button>
                </form>
            @endif

            @if ($document->approval_state === 'APPROVED' && ! in_array((int) $currentAdmin->id, [(int) $document->uploaded_by, (int) $document->approved_user_id], true) && in_array($currentAdmin->role, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_STAFF, \App\Models\User::ROLE_PROJECT_MANAGER], true))
                <form method="POST" action="{{ route('vault.documents.release', $document) }}" class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-xs space-y-3">
                    @csrf
                    <h2 class="font-display text-lg font-bold text-brand-deep">Final Release Authorization</h2>
                    <p class="text-xs text-concrete">Independent of uploader and approver. Unlocks portal or public downloads per document classification.</p>
                    <div>
                        <label for="rel-status" class="block text-xs font-semibold mb-1">Issue Status *</label>
                        <select id="rel-status" name="issue_status" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-3 text-xs">
                            <option value="FOR TENDER">FOR TENDER</option>
                            <option value="FOR CONSTRUCTION">FOR CONSTRUCTION</option>
                        </select>
                    </div>
                    <div>
                        <label for="rel-comments" class="block text-xs font-semibold mb-1">Release Note</label>
                        <input id="rel-comments" name="comments" type="text" autocomplete="off" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-3 text-xs">
                    </div>
                    <button type="submit" class="min-h-[44px] rounded-xl bg-brand px-5 text-xs font-bold text-white hover:bg-brand-deep">
                        Authorize Formal Release
                    </button>
                </form>
            @endif
        </section>

        <!-- SHA-256 Event Chain -->
        <section class="lg:col-span-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-display text-lg font-bold text-brand-deep">Immutable Workflow Chain</h2>
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $chainVerified ? 'bg-mint text-brand-deep' : 'bg-red-100 text-red-800' }}">
                    {{ $chainVerified ? 'SHA-256 CHAIN VERIFIED' : 'INTEGRITY ERROR' }}
                </span>
            </div>

            <div class="divide-y divide-slate-100 text-xs">
                @forelse ($document->events as $event)
                    <div class="py-3 space-y-1">
                        <div class="flex items-center justify-between font-bold text-charcoal">
                            <span>{{ $event->action }} ({{ $event->from_status ?? '—' }} &rarr; {{ $event->to_status }})</span>
                            <span class="font-mono text-concrete">{{ substr($event->event_hash, 0, 12) }}</span>
                        </div>
                        <p class="text-concrete">
                            Actor: {{ $event->actor?->name ?? 'System' }} · {{ $event->created_at?->setTimezone('Africa/Nairobi')->format('Y-m-d H:i:s') }} EAT
                        </p>
                        @if ($event->comments)
                            <p class="text-slate-700">{{ $event->comments }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-concrete py-4">Document stays in DRAFT until scanned CLEAN and submitted for review.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
