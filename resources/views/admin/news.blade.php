@extends('layouts.efios')

@section('content')
<div class="space-y-8">
    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
        <p class="text-xs font-bold uppercase tracking-wider text-brand">Editorial Moderation &amp; Feed SSRF Defense</p>
        <h1 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-brand-deep">News Briefings &amp; RSS/Atom Sources</h1>
        <p class="mt-1 text-sm text-concrete">Feed sources undergo public-IP and redirect SSRF validation before fetching; all fetched items enter moderation queue unless explicitly published by staff.</p>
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

    <!-- Publish Staff Briefing -->
    <form method="POST" action="{{ route('admin.news.items.store') }}" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
        @csrf
        <h2 class="font-display text-lg font-bold text-brand-deep">Publish Editorial News Item</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <label for="news-title" class="block text-xs font-semibold mb-1">Headline *</label>
                <input id="news-title" name="title" type="text" required autocomplete="off" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div>
                <label for="news-region" class="block text-xs font-semibold mb-1">Region *</label>
                <select id="news-region" name="region" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                    @foreach ($regions as $r)
                        <option value="{{ $r }}">{{ strtoupper($r) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="news-url" class="block text-xs font-semibold mb-1">External Reference Link</label>
                <input id="news-url" name="url" type="url" autocomplete="url" placeholder="https://..." class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div class="sm:col-span-4">
                <label for="news-excerpt" class="block text-xs font-semibold mb-1">Summary Excerpt *</label>
                <textarea id="news-excerpt" name="excerpt" rows="2" required class="w-full rounded-xl border border-slate-300 p-3 text-sm"></textarea>
            </div>
        </div>
        <button type="submit" class="min-h-[44px] rounded-xl bg-brand px-5 text-sm font-bold text-white hover:bg-brand-deep">
            Publish Approved Item
        </button>
    </form>

    @if ($isOrgAdmin)
        <!-- SSRF-Protected RSS Sources (Admin Only) -->
        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs space-y-5">
            <div>
                <h2 class="font-display text-lg font-bold text-brand-deep">Registered External RSS / Atom Sources</h2>
                <p class="text-xs text-concrete">Restricted to organization administrators. Blocks loopback, private RFC1918, metadata, embedded credentials, and non-standard ports.</p>
            </div>

            @if ($sources->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($sources as $source)
                        <div class="py-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                            <div>
                                <p class="font-semibold text-charcoal">{{ $source->name }} <span class="text-xs font-mono text-concrete">({{ $source->default_region }})</span></p>
                                <p class="text-xs text-concrete break-all">{{ $source->url }}</p>
                                @if ($source->last_status)
                                    <p class="text-[11px] text-slate-500">Status: {{ $source->last_status }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('admin.news.sources.fetch', $source) }}">
                                    @csrf
                                    <button type="submit" class="min-h-[38px] rounded-lg border border-slate-300 px-3 text-xs font-semibold hover:bg-slate-50">
                                        Fetch Now
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.news.sources.destroy', $source) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="min-h-[38px] rounded-lg border border-red-200 px-3 text-xs font-semibold text-red-700 hover:bg-red-50">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.news.sources.store') }}" class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                @csrf
                <div>
                    <label for="src-name" class="block text-xs font-semibold mb-1">Source Name *</label>
                    <input id="src-name" name="name" type="text" required autocomplete="off" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 text-sm">
                </div>
                <div>
                    <label for="src-url" class="block text-xs font-semibold mb-1">Public RSS / Atom URL *</label>
                    <input id="src-url" name="url" type="url" required autocomplete="url" placeholder="https://example.org/feed.xml" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 text-sm">
                </div>
                <div>
                    <label for="src-region" class="block text-xs font-semibold mb-1">Default Region *</label>
                    <select id="src-region" name="default_region" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 text-sm">
                        @foreach ($regions as $r)
                            <option value="{{ $r }}">{{ strtoupper($r) }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="min-h-[44px] rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-deep">
                    + Register Feed Source
                </button>
            </form>
        </section>
    @endif

    <!-- Moderation Queue -->
    <section class="rounded-3xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="font-display text-lg font-bold text-brand-deep">News Items Moderation Queue ({{ $items->total() }})</h2>
        </div>

        <div class="divide-y divide-slate-100">
            @foreach ($items as $item)
                <article class="p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div class="space-y-1 max-w-3xl">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full px-2.5 py-0.5 font-bold uppercase {{ $item->status === 'approved' ? 'bg-mint text-brand-deep' : ($item->status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-800') }}">
                                {{ $item->status }}
                            </span>
                            <span class="font-mono text-concrete">{{ strtoupper(str_replace('-', ' ', $item->region)) }} · {{ $item->origin }}</span>
                            <span class="text-concrete">{{ $item->source_name }}</span>
                        </div>
                        <h3 class="font-semibold text-charcoal">{{ $item->title }}</h3>
                        <p class="text-xs text-concrete line-clamp-2">{{ $item->excerpt }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.news.items.update', $item) }}" class="flex items-center gap-2 shrink-0">
                        @csrf
                        @method('PATCH')
                        <label for="ni-st-{{ $item->id }}" class="sr-only">Moderation Status</label>
                        <select id="ni-st-{{ $item->id }}" name="status" class="min-h-[40px] rounded-lg border border-slate-300 px-2.5 text-xs">
                            <option value="pending" @selected($item->status === 'pending')>Pending</option>
                            <option value="approved" @selected($item->status === 'approved')>Approved</option>
                            <option value="rejected" @selected($item->status === 'rejected')>Rejected</option>
                        </select>
                        <button type="submit" class="min-h-[40px] rounded-lg bg-brand px-3.5 text-xs font-bold text-white">Save</button>
                    </form>
                </article>
            @endforeach
        </div>

        @if ($items->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $items->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
