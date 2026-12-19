<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? $company['name'] }}</title>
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

    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="font-display text-base sm:text-lg font-extrabold tracking-tight text-charcoal">
                EDENVILLE <span class="text-brand">CONSTRUCTIONS</span>
            </a>

            <button id="edv-public-nav-toggle" type="button" aria-expanded="false" aria-controls="edv-public-nav-drawer" class="lg:hidden inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl border border-slate-300 px-3 text-xs font-bold text-charcoal">
                Menu
            </button>

            <nav class="hidden lg:flex items-center gap-5 text-sm font-medium text-charcoal" aria-label="Primary website navigation">
                <a href="{{ route('services.index') }}" class="hover:text-brand {{ request()->routeIs('services.*') ? 'text-brand font-bold' : '' }}">Services</a>
                <a href="{{ route('projects') }}" class="hover:text-brand {{ request()->routeIs('projects') ? 'text-brand font-bold' : '' }}">Projects</a>
                <a href="{{ route('library') }}" class="hover:text-brand {{ request()->routeIs('library') ? 'text-brand font-bold' : '' }}">Library</a>
                <a href="{{ route('news') }}" class="hover:text-brand {{ request()->routeIs('news') ? 'text-brand font-bold' : '' }}">News</a>
                <a href="{{ route('shop') }}" class="hover:text-brand {{ request()->routeIs('shop') ? 'text-brand font-bold' : '' }}">Shop</a>
                <a href="{{ route('careers') }}" class="hover:text-brand {{ request()->routeIs('careers') ? 'text-brand font-bold' : '' }}">Careers</a>
                <a href="{{ route('login') }}" class="text-concrete hover:text-charcoal">EFIOS Sign In</a>
                <a href="{{ route('contact') }}" class="inline-flex min-h-[42px] items-center rounded-lg bg-brand px-4 text-xs font-bold text-white hover:bg-brand-deep transition">
                    Start a Project
                </a>
            </nav>
        </div>

        <nav id="edv-public-nav-drawer" class="hidden lg:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1 text-sm font-medium" aria-label="Mobile website navigation">
            <a href="{{ route('services.index') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5">Services (12 Disciplines)</a>
            <a href="{{ route('projects') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5">Projects &amp; Case Studies</a>
            <a href="{{ route('library') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5">Technical Library</a>
            <a href="{{ route('news') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5">Industry News</a>
            <a href="{{ route('shop') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5">Packages &amp; Materials Shop</a>
            <a href="{{ route('careers') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5">Careers</a>
            <a href="{{ route('login') }}" class="block min-h-[44px] rounded-xl px-3 py-2.5 text-brand">EFIOS Portal Sign In</a>
            <a href="{{ route('contact') }}" class="block min-h-[44px] rounded-xl bg-brand px-4 py-3 text-center font-bold text-white">Start a Project</a>
        </nav>
    </header>

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 text-sm text-concrete">
            <div>
                <p class="font-display text-base font-extrabold text-charcoal">EDENVILLE <span class="text-brand">CONSTRUCTIONS</span></p>
                <p class="mt-2.5 leading-relaxed">{{ $company['address_line1'] }}<br>{{ $company['address_line2'] }}</p>
            </div>
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-charcoal mb-3">Company</h2>
                <ul class="space-y-2">
                    <li><a href="{{ route('about') }}" class="hover:text-brand">About Edenville</a></li>
                    <li><a href="{{ route('services.index') }}" class="hover:text-brand">Engineering &amp; Services</a></li>
                    <li><a href="{{ route('quality') }}" class="hover:text-brand">Quality, Safety &amp; Sustainability</a></li>
                    <li><a href="{{ route('careers') }}" class="hover:text-brand">Careers</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-charcoal mb-3">Resources &amp; Procurement</h2>
                <ul class="space-y-2">
                    <li><a href="{{ route('procurement') }}" class="hover:text-brand">Procurement &amp; Prequalification</a></li>
                    <li><a href="{{ route('library') }}" class="hover:text-brand">Pre-Construction Checklists</a></li>
                    <li><a href="{{ route('insights') }}" class="hover:text-brand">Engineering Insights</a></li>
                    <li><a href="{{ route('shop') }}" class="hover:text-brand">Packages &amp; Quote Catalog</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-charcoal mb-3">Contact</h2>
                <ul class="space-y-2">
                    <li>{{ $company['phone'] }}</li>
                    <li><a href="mailto:{{ $company['email'] }}" class="hover:text-brand break-all">{{ $company['email'] }}</a></li>
                    <li><a href="{{ route('contact') }}" class="font-semibold text-brand hover:underline">Submit a project enquiry &rarr;</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-slate-100">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-concrete">
                <p>&copy; {{ now()->year }} {{ $company['legal_name'] }}.</p>
                <p>
                    <a href="{{ route('privacy-terms') }}#privacy" class="underline hover:text-charcoal">Privacy Policy</a>
                    &middot;
                    <a href="{{ route('privacy-terms') }}#terms" class="underline hover:text-charcoal">Terms of Service</a>
                </p>
            </div>
        </div>
    </footer>
</body>
</html>
