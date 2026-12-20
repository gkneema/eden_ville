<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('efios.site_name').' · EFIOS' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-canvas text-charcoal antialiased">
    <div id="efios-page-progress" class="efios-page-progress" aria-hidden="true"></div>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-brand-deep focus:px-4 focus:py-2 focus:text-white">
        Skip to content
    </a>

    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-brand-deep text-white shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-4">
            <a href="{{ auth()->check() ? route('portal.index') : route('home') }}" class="flex items-center gap-3 min-w-0">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-brand-deep font-display font-extrabold text-sm">EC</span>
                <span class="min-w-0">
                    <span class="block font-display text-sm sm:text-base font-bold tracking-tight truncate">EDENVILLE <span class="text-gold">EFIOS</span></span>
                    <span class="block text-[11px] text-slate-300 truncate">Engineering Intelligence &amp; Governance</span>
                </span>
            </a>

            @auth
                <button id="efios-mobile-nav-toggle" type="button" aria-expanded="false" aria-controls="efios-mobile-nav-drawer" class="lg:hidden inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl border border-white/25 px-3 text-xs font-semibold text-white">
                    Menu
                </button>

                <nav class="hidden lg:flex items-center gap-2 text-sm" aria-label="Primary EFIOS navigation">
                    <a href="{{ route('portal.index') }}" class="rounded-lg px-3 py-2 font-medium {{ request()->routeIs('portal.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                        Project Portal
                    </a>
                    @if (isset($activeOrg) && in_array(auth()->user()->role, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_STAFF], true))
                        <a href="{{ route('admin.documents.index') }}" class="rounded-lg px-3 py-2 font-medium {{ request()->routeIs('admin.documents.*', 'vault.documents.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                            Documents
                        </a>
                        <a href="{{ route('admin.leads.index') }}" class="rounded-lg px-3 py-2 font-medium {{ request()->routeIs('admin.leads.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                            CRM Leads
                        </a>
                        <a href="{{ route('admin.news.index') }}" class="rounded-lg px-3 py-2 font-medium {{ request()->routeIs('admin.news.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                            News &amp; Feeds
                        </a>
                    @endif
                    @if (isset($activeOrg) && auth()->user()->role === \App\Models\User::ROLE_ADMIN)
                        <a href="{{ route('admin.dashboard') }}" class="rounded-lg px-3 py-2 font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                            Overview
                        </a>
                        <a href="{{ route('admin.organizations.index') }}" class="rounded-lg px-3 py-2 font-medium {{ request()->routeIs('admin.organizations.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                            Organizations
                        </a>
                        <a href="{{ route('admin.users.index') }}" class="rounded-lg px-3 py-2 font-medium {{ request()->routeIs('admin.users.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                            Users &amp; RBAC
                        </a>
                        <a href="{{ route('admin.audit.index') }}" class="rounded-lg px-3 py-2 font-medium {{ request()->routeIs('admin.audit.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                            Audit Trail
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="ml-2 rounded-lg bg-gold px-3.5 py-2 text-xs font-bold text-charcoal hover:bg-amber-300 transition">
                            Sign Out
                        </button>
                    </form>
                </nav>
            @endauth
        </div>

        @auth
            <nav id="efios-mobile-nav-drawer" class="hidden lg:hidden border-t border-white/15 bg-brand-deep px-4 py-3 space-y-1.5 text-sm" aria-label="Mobile navigation">
                <a href="{{ route('portal.index') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('portal.*') ? 'bg-white/15 text-white' : 'text-slate-200' }}">
                    Project Portal
                </a>
                @if (isset($activeOrg) && in_array(auth()->user()->role, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_STAFF], true))
                    <a href="{{ route('admin.documents.index') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('admin.documents.*', 'vault.documents.*') ? 'bg-white/15 text-white' : 'text-slate-200' }}">
                        Document Vault
                    </a>
                    <a href="{{ route('admin.leads.index') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('admin.leads.*') ? 'bg-white/15 text-white' : 'text-slate-200' }}">
                        CRM Leads &amp; Careers
                    </a>
                    <a href="{{ route('admin.news.index') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('admin.news.*') ? 'bg-white/15 text-white' : 'text-slate-200' }}">
                        News &amp; Feeds
                    </a>
                @endif
                @if (isset($activeOrg) && auth()->user()->role === \App\Models\User::ROLE_ADMIN)
                    <a href="{{ route('admin.dashboard') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-white/15 text-white' : 'text-slate-200' }}">
                        Admin Overview
                    </a>
                    <a href="{{ route('admin.organizations.index') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('admin.organizations.*') ? 'bg-white/15 text-white' : 'text-slate-200' }}">
                        Organizations
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('admin.users.*') ? 'bg-white/15 text-white' : 'text-slate-200' }}">
                        Users &amp; RBAC
                    </a>
                    <a href="{{ route('admin.audit.index') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('admin.audit.*') ? 'bg-white/15 text-white' : 'text-slate-200' }}">
                        Audit Trail
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="pt-1">
                    @csrf
                    <button type="submit" class="w-full min-h-[44px] rounded-xl bg-gold px-4 py-2.5 text-xs font-bold text-charcoal">
                        Sign Out
                    </button>
                </form>
            </nav>
        @endauth
    </header>

    <main id="main-content" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-8">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-concrete">
            <p>&copy; {{ now()->year }} {{ config('efios.site_name') }} · EFIOS {{ config('efios.platform_version') }}</p>
            <p>Fail-closed tenant isolation · Tamper-evident audit chain</p>
        </div>
    </footer>
</body>
</html>
