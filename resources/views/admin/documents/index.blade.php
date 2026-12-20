@extends('layouts.efios')

@section('content')
<div class="space-y-8">
    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
        <p class="text-xs font-bold uppercase tracking-wider text-brand">Controlled Document Vault · {{ $activeOrg->name }}</p>
        <h1 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-brand-deep">Governed Engineering, Commercial &amp; Client Documents</h1>
        <p class="mt-1 text-sm text-concrete">
            Non-webroot randomized file storage, magic-byte container validation, SHA-256 checksums, fail-closed malware scans, and four-eyes release enforcement.
        </p>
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

    <!-- Upload Controlled Document -->
    <form method="POST" action="{{ route('admin.documents.store') }}" enctype="multipart/form-data" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
        @csrf
        <h2 class="font-display text-lg font-bold text-brand-deep">Upload Controlled Revision (Starts as DRAFT)</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <label for="doc-title" class="block text-xs font-semibold mb-1">Document Title *</label>
                <input id="doc-title" name="title" type="text" required autocomplete="off" value="{{ old('title') }}" placeholder="e.g. Foundation General Arrangement Plan" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div>
                <label for="doc-number" class="block text-xs font-semibold mb-1">Document Number *</label>
                <input id="doc-number" name="doc_number" type="text" required autocomplete="off" value="{{ old('doc_number') }}" placeholder="EDV-STR-001" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm uppercase">
            </div>
            <div>
                <label for="doc-revision" class="block text-xs font-semibold mb-1">Revision *</label>
                <input id="doc-revision" name="revision" type="text" required autocomplete="off" value="{{ old('revision', 'P01') }}" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm uppercase">
            </div>
            <div>
                <label for="doc-project" class="block text-xs font-semibold mb-1">Project (required unless internal/public)</label>
                <select id="doc-project" name="project_id" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                    <option value="">Organization-Wide / No Project</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected((int) old('project_id') === $project->id)>{{ $project->code }} · {{ $project->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="doc-type" class="block text-xs font-semibold mb-1">Discipline / Type *</label>
                <select id="doc-type" name="document_type" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                    @foreach ($documentTypes as $type)
                        <option value="{{ $type }}" @selected(old('document_type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="doc-access" class="block text-xs font-semibold mb-1">Access Boundary *</label>
                <select id="doc-access" name="access_level" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                    @foreach ($accessLevels as $level)
                        <option value="{{ $level }}" @selected(old('access_level', 'internal') === $level)>{{ $level }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="doc-classification" class="block text-xs font-semibold mb-1">Security Classification *</label>
                <select id="doc-classification" name="classification" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                    @foreach ($classifications as $class)
                        <option value="{{ $class }}" @selected(old('classification', 'INTERNAL') === $class)>{{ $class }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="doc-date" class="block text-xs font-semibold mb-1">Issue Date</label>
                <input id="doc-date" name="issue_date" type="date" value="{{ old('issue_date') }}" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div>
                <label for="doc-supersedes" class="block text-xs font-semibold mb-1">Supersedes Revision (Optional)</label>
                <select id="doc-supersedes" name="supersedes_id" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                    <option value="">None (First Revision)</option>
                    @foreach ($supersedeCandidates as $cand)
                        <option value="{{ $cand->id }}">{{ $cand->doc_number }} rev {{ $cand->revision }} · {{ $cand->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="doc-file" class="block text-xs font-semibold mb-1">Controlled File (.pdf, .dwg, .dxf, .ifc, .docx, .xlsx, images) *</label>
                <input id="doc-file" name="file" type="file" required class="w-full rounded-xl border border-slate-300 p-2 text-xs">
            </div>
            <div class="sm:col-span-4">
                <label for="doc-desc" class="block text-xs font-semibold mb-1">Revision Scope Note</label>
                <textarea id="doc-desc" name="description" rows="2" class="w-full rounded-xl border border-slate-300 p-3 text-sm">{{ old('description') }}</textarea>
            </div>
        </div>
        <button type="submit" class="min-h-[44px] rounded-xl bg-brand px-5 text-sm font-bold text-white hover:bg-brand-deep">
            Upload to Controlled Vault
        </button>
    </form>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('admin.documents.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
        <div>
            <label for="f-status" class="block text-xs font-semibold mb-1">Document Status</label>
            <select id="f-status" name="status" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                <option value="">All Statuses</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f-class" class="block text-xs font-semibold mb-1">Classification</label>
            <select id="f-class" name="classification" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                <option value="">All Classifications</option>
                @foreach ($classifications as $cl)
                    <option value="{{ $cl }}" @selected($filters['classification'] === $cl)>{{ $cl }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f-proj" class="block text-xs font-semibold mb-1">Project</label>
            <select id="f-proj" name="project_id" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                <option value="0">All Projects</option>
                @foreach ($projects as $proj)
                    <option value="{{ $proj->id }}" @selected($filters['project_id'] === $proj->id)>{{ $proj->code }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 min-h-[44px] rounded-xl bg-brand px-4 text-xs font-bold text-white">Filter</button>
            <a href="{{ route('admin.documents.index') }}" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 px-3 text-xs font-semibold">Reset</a>
        </div>
    </form>

    <!-- Register -->
    <section class="rounded-3xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="font-display text-lg font-bold text-brand-deep">Controlled Document Register ({{ $documents->total() }})</h2>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($documents as $doc)
                <article class="p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full bg-mint px-2.5 py-0.5 font-mono font-bold text-brand-deep">{{ $doc->doc_number }} rev {{ $doc->revision }}</span>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-bold text-charcoal">{{ $doc->status }} / {{ $doc->approval_state }}</span>
                            <span class="rounded-full px-2.5 py-0.5 font-bold {{ $doc->scan_status === 'CLEAN' ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">
                                Scan: {{ $doc->scan_status }}
                            </span>
                            <span class="font-mono text-concrete">{{ $doc->classification }} · {{ $doc->access_level }}</span>
                        </div>
                        <h3 class="font-semibold text-charcoal">{{ $doc->title }}</h3>
                        <p class="text-xs text-concrete">
                            File: {{ $doc->original_name }} ({{ number_format($doc->size_bytes / 1024, 1) }} KB)
                            @if ($doc->project)
                                · Project: {{ $doc->project->code }}
                            @endif
                            · Uploaded by: {{ $doc->uploader?->name ?? 'System' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('vault.documents.show', $doc) }}" class="inline-flex min-h-[40px] items-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-deep">
                            Open Governance &amp; Workflow
                        </a>
                    </div>
                </article>
            @empty
                <p class="p-8 text-center text-sm text-concrete">No controlled documents registered inside {{ $activeOrg->name }} yet.</p>
            @endforelse
        </div>

        @if ($documents->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $documents->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
