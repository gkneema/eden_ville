@extends('layouts.efios')

@section('content')
<div class="max-w-md mx-auto py-8 sm:py-12">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm efios-reveal">
        <p class="text-xs font-bold uppercase tracking-wider text-brand">Edenville Constructions Limited</p>
        <h1 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-brand-deep">Sign in to EFIOS</h1>
        <p class="mt-2 text-sm text-concrete">
            Access project workspaces, governed documents, and organization administration under dual-boundary RBAC.
        </p>

        @if (session('status'))
            <div class="mt-4 rounded-2xl border border-emerald-200 bg-mint px-4 py-3 text-xs sm:text-sm font-medium text-brand-deep" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs sm:text-sm text-red-800" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="login-email" class="block text-xs font-semibold uppercase tracking-wide text-charcoal mb-1.5">Work Email</label>
                <input id="login-email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" autofocus class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-charcoal focus:border-brand focus:outline-none">
            </div>
            <div>
                <label for="login-password" class="block text-xs font-semibold uppercase tracking-wide text-charcoal mb-1.5">Password</label>
                <input id="login-password" name="password" type="password" required autocomplete="current-password" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-charcoal focus:border-brand focus:outline-none">
            </div>
            <button type="submit" class="w-full min-h-[44px] rounded-xl bg-brand px-4 text-sm font-bold text-white shadow-xs hover:bg-brand-deep transition">
                Sign In Securely
            </button>
        </form>
    </div>
</div>
@endsection
