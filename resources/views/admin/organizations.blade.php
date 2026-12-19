@extends('layouts.efios')

@section('content')
<div class="space-y-6">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
        <p class="text-xs font-bold uppercase tracking-wider text-brand">Multi-Tenant Isolation</p>
        <h1 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-brand-deep">Organizations &amp; Hierarchy</h1>
        <p class="mt-1 text-sm text-concrete">Every tenant record, project, and document inherits strict organization isolation with cycle-guarded hierarchy checks.</p>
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

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach ($organizations as $org)
            <article class="rounded-2xl border {{ $org->id === $activeOrg->id ? 'border-brand' : 'border-slate-200' }} bg-white p-5 shadow-xs space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $org->status === 'ACTIVE' ? 'bg-mint text-brand-deep' : 'bg-slate-100 text-concrete' }}">
                        {{ $org->status }}
                    </span>
                    <span class="text-xs text-concrete font-mono">{{ $org->slug }}</span>
                </div>
                <div>
                    <h2 class="font-display text-lg font-bold text-charcoal">{{ $org->name }}</h2>
                    <p class="text-xs text-concrete mt-1">
                        {{ $org->memberships_count }} member(s) · {{ $org->clients_count }} client(s) · {{ $org->projects_count }} project(s)
                        @if ($org->parent)
                            · Parent: {{ $org->parent->name }}
                        @endif
                    </p>
                </div>

                @if ($isRootOwner)
                    <form method="POST" action="{{ route('admin.organizations.update', $org) }}" class="pt-2 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-2 items-end">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="org-parent-{{ $org->id }}" class="block text-[11px] font-semibold text-concrete mb-1">Parent Org</label>
                            <select id="org-parent-{{ $org->id }}" name="parent_organization_id" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-2 text-xs">
                                <option value="">None (Root)</option>
                                @foreach ($organizations as $candidate)
                                    <option value="{{ $candidate->id }}" @selected($org->parent_organization_id === $candidate->id)>{{ $candidate->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="org-status-{{ $org->id }}" class="block text-[11px] font-semibold text-concrete mb-1">Status</label>
                            <select id="org-status-{{ $org->id }}" name="status" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-2 text-xs">
                                <option value="ACTIVE" @selected($org->status === 'ACTIVE')>ACTIVE</option>
                                <option value="INACTIVE" @selected($org->status === 'INACTIVE')>INACTIVE</option>
                            </select>
                        </div>
                        <button type="submit" class="min-h-[40px] rounded-lg bg-brand px-3 text-xs font-bold text-white hover:bg-brand-deep">
                            Update Hierarchy
                        </button>
                    </form>
                @endif
            </article>
        @endforeach
    </div>

    @if ($isRootOwner)
        <form method="POST" action="{{ route('admin.organizations.store') }}" class="rounded-3xl border border-dashed border-slate-300 bg-white p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            @csrf
            <div>
                <label for="new-org-name" class="block text-xs font-semibold text-charcoal mb-1">Tenant Organization Name *</label>
                <input id="new-org-name" name="name" type="text" required placeholder="e.g. Edenville Coast Division" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div>
                <label for="new-org-slug" class="block text-xs font-semibold text-charcoal mb-1">Slug (Optional)</label>
                <input id="new-org-slug" name="slug" type="text" placeholder="Auto-generated if blank" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div>
                <label for="new-org-parent" class="block text-xs font-semibold text-charcoal mb-1">Parent Organization</label>
                <select id="new-org-parent" name="parent_organization_id" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                    <option value="">None (Standalone)</option>
                    @foreach ($organizations as $org)
                        <option value="{{ $org->id }}">{{ $org->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="min-h-[44px] rounded-xl bg-brand px-4 text-sm font-bold text-white hover:bg-brand-deep">
                + Provision Organization
            </button>
        </form>
    @endif
</div>
@endsection
