@extends('layouts.efios')

@section('content')
<div class="space-y-6">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
        <p class="text-xs font-bold uppercase tracking-wider text-brand">Dual-Boundary Authorization · {{ $activeOrg->name }}</p>
        <h1 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-brand-deep">Users, Organization Roles &amp; Project Grants</h1>
        <p class="mt-1 text-sm text-concrete">
            Internal access requires both a compatible global account role and an active organization grant (<code class="font-mono text-xs text-charcoal">OWNER</code>/<code class="font-mono text-xs text-charcoal">ADMIN</code>, <code class="font-mono text-xs text-charcoal">STAFF</code>, <code class="font-mono text-xs text-charcoal">FINANCE</code>, <code class="font-mono text-xs text-charcoal">PROCUREMENT</code>). External roles access only explicitly granted projects.
        </p>
    </div>

    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-mint px-4 py-3 text-sm font-medium text-brand-deep" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if (session('temporary_password'))
        <div class="rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="status">
            <strong>One-Time Temporary Password:</strong> <code class="font-mono font-bold">{{ session('temporary_password') }}</code> — deliver securely out-of-band. It will not be shown again or logged.
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Create Scoped User -->
    <form method="POST" action="{{ route('admin.users.store') }}" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
        @csrf
        <h2 class="font-display text-lg font-bold text-brand-deep">Provision Account in {{ $activeOrg->name }}</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label for="create-user-name" class="block text-xs font-semibold mb-1">Full Name *</label>
                <input id="create-user-name" name="name" type="text" required class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div>
                <label for="create-user-email" class="block text-xs font-semibold mb-1">Email *</label>
                <input id="create-user-email" name="email" type="email" required class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
            <div>
                <label for="create-user-role" class="block text-xs font-semibold mb-1">Account Role *</label>
                <select id="create-user-role" name="role" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                    @foreach ($accountRoles as $role)
                        <option value="{{ $role }}">{{ $role }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="create-user-org-role" class="block text-xs font-semibold mb-1">Org Role (for internal roles)</label>
                <select id="create-user-org-role" name="organization_role" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                    <option value="">None / External</option>
                    @foreach ($orgRoles as $orgRole)
                        <option value="{{ $orgRole }}">{{ $orgRole }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="create-user-project" class="block text-xs font-semibold mb-1">Optional Project Grant</label>
                <select id="create-user-project" name="project_id" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                    <option value="">None</option>
                    @foreach ($orgProjects as $proj)
                        <option value="{{ $proj->id }}">{{ $proj->code }} · {{ $proj->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="create-user-proj-role" class="block text-xs font-semibold mb-1">Project Grant Role</label>
                <select id="create-user-proj-role" name="project_role" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                    @foreach ($projectRoles as $pRole)
                        <option value="{{ $pRole }}">{{ $pRole }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="create-user-password" class="block text-xs font-semibold mb-1">Initial Password (leave blank to auto-generate one-time password)</label>
                <input id="create-user-password" name="password" type="password" autocomplete="new-password" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>
        </div>
        <button type="submit" class="min-h-[44px] rounded-xl bg-brand px-5 text-sm font-bold text-white hover:bg-brand-deep">
            + Create Account
        </button>
    </form>

    <!-- Scoped Users Roster -->
    <section class="rounded-3xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="font-display text-lg font-bold text-brand-deep">Organization Users ({{ $users->count() }})</h2>
        </div>

        <div class="divide-y divide-slate-100">
            @foreach ($users as $member)
                @php
                    $orgMembership = $member->organizationMemberships->first();
                @endphp
                <div class="p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-semibold text-charcoal">{{ $member->name }}</p>
                            <p class="text-xs text-concrete">{{ $member->email }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full px-2.5 py-0.5 font-bold {{ $member->is_active ? 'bg-mint text-brand-deep' : 'bg-red-50 text-red-700' }}">
                                {{ $member->is_active ? 'Active' : 'Deactivated' }}
                            </span>
                            <form method="POST" action="{{ route('admin.users.reset-password', $member) }}">
                                @csrf
                                <button type="submit" class="min-h-[38px] rounded-lg border border-slate-300 px-3 font-semibold text-charcoal hover:bg-slate-50">
                                    Reset Password &amp; Revoke Sessions
                                </button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.users.update', $member) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 items-end">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="u-name-{{ $member->id }}" class="block text-[11px] font-semibold text-concrete mb-1">Name</label>
                            <input id="u-name-{{ $member->id }}" name="name" type="text" value="{{ $member->name }}" required class="w-full min-h-[40px] rounded-lg border border-slate-300 px-2.5 text-xs">
                        </div>
                        <div>
                            <label for="u-role-{{ $member->id }}" class="block text-[11px] font-semibold text-concrete mb-1">Account Role</label>
                            <select id="u-role-{{ $member->id }}" name="role" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-2 text-xs">
                                @foreach ($accountRoles as $role)
                                    <option value="{{ $role }}" @selected($member->role === $role)>{{ $role }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="u-org-role-{{ $member->id }}" class="block text-[11px] font-semibold text-concrete mb-1">Org Grant Role</label>
                            <select id="u-org-role-{{ $member->id }}" name="organization_role" class="w-full min-h-[40px] rounded-lg border border-slate-300 px-2 text-xs">
                                <option value="">None</option>
                                @foreach ($orgRoles as $orgRole)
                                    <option value="{{ $orgRole }}" @selected($orgMembership?->organization_role === $orgRole)>{{ $orgRole }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex flex-wrap gap-3 text-xs">
                            <label class="inline-flex items-center gap-1.5">
                                <input type="checkbox" name="is_active" value="1" @checked($member->is_active) class="rounded border-slate-300 text-brand">
                                Account Active
                            </label>
                            <label class="inline-flex items-center gap-1.5">
                                <input type="checkbox" name="org_membership_active" value="1" @checked($orgMembership?->is_active ?? false) class="rounded border-slate-300 text-brand">
                                Org Grant Active
                            </label>
                        </div>
                        <button type="submit" class="min-h-[40px] rounded-lg bg-brand px-3 text-xs font-bold text-white hover:bg-brand-deep">
                            Save Access
                        </button>
                    </form>

                    @if ($member->projectMemberships->isNotEmpty())
                        <p class="text-xs text-concrete">
                            Project Grants:
                            @foreach ($member->projectMemberships as $pm)
                                <span class="inline-block rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-charcoal">
                                    {{ $pm->project->code }}:{{ $pm->project_role }} ({{ $pm->is_active ? 'active' : 'off' }})
                                </span>
                            @endforeach
                        </p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    <!-- Project Membership Assignment -->
    @if ($orgProjects->isNotEmpty() && $users->isNotEmpty())
        <section class="rounded-3xl border border-dashed border-slate-300 bg-white p-6 space-y-4">
            <div>
                <h2 class="font-display text-lg font-bold text-brand-deep">Assign Project Membership Grant</h2>
                <p class="text-xs text-concrete">Grant an external or scoped user explicit project-level visibility inside {{ $activeOrg->name }}.</p>
            </div>
            <form method="POST" action="{{ route('admin.project-memberships.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                @csrf
                <div>
                    <label for="pm-user" class="block text-xs font-semibold mb-1">User</label>
                    <select id="pm-user" name="user_id" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}">{{ $u->email }} ({{ $u->role }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="pm-project" class="block text-xs font-semibold mb-1">Project</label>
                    <select id="pm-project" name="project_id" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                        @foreach ($orgProjects as $proj)
                            <option value="{{ $proj->id }}">{{ $proj->code }} · {{ $proj->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="pm-role" class="block text-xs font-semibold mb-1">Project Role</label>
                    <select id="pm-role" name="project_role" class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3 text-sm">
                        @foreach ($projectRoles as $pRole)
                            <option value="{{ $pRole }}">{{ $pRole }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-3">
                    <label class="inline-flex items-center gap-1.5 text-xs">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-brand">
                        Active
                    </label>
                    <button type="submit" class="flex-1 min-h-[44px] rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-deep">
                        Assign Grant
                    </button>
                </div>
            </form>
        </section>
    @endif
</div>
@endsection
