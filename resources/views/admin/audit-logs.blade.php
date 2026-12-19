@extends('layouts.efios')

@section('content')
<div class="space-y-6">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-brand">Tamper-Evident Security Trail</p>
            <h1 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-brand-deep">Organization Audit Logs</h1>
            <p class="mt-1 text-sm text-concrete">Scoped to {{ $activeOrg->name }} · Sensitive credentials redacted automatically prior to SHA-256 chaining.</p>
        </div>
        <span class="inline-flex items-center rounded-full px-4 py-2 text-xs font-bold {{ $chainStatus['valid'] ? 'bg-mint text-brand-deep' : 'bg-red-100 text-red-800' }}">
            {{ $chainStatus['valid'] ? 'SHA-256 Chain Intact ('.$chainStatus['checked'].' rows)' : 'Chain Mismatch at ID #'.$chainStatus['broken_id'] }}
        </span>
    </div>

    <section class="rounded-3xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-concrete">
                    <tr>
                        <th class="px-5 py-3 text-left">ID / Time (EAT)</th>
                        <th class="px-5 py-3 text-left">Action &amp; Entity</th>
                        <th class="px-5 py-3 text-left">Actor</th>
                        <th class="px-5 py-3 text-left">Sanitized Detail</th>
                        <th class="px-5 py-3 text-left">Event Hash</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-mono text-xs font-bold text-charcoal">#{{ $log->id }}</span>
                                <p class="text-xs text-concrete">{{ $log->created_at?->setTimezone('Africa/Nairobi')->format('Y-m-d H:i:s') }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-charcoal">{{ $log->action }}</p>
                                <p class="text-xs text-concrete">{{ $log->entity_type }} #{{ $log->entity_id ?? '—' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-charcoal">
                                {{ $log->actor?->email ?? 'system' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-concrete max-w-xs break-all">
                                {{ $log->detail_json ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-[11px] text-concrete">
                                {{ substr($log->event_hash, 0, 14) }}&hellip;
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-concrete">No audit records yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="md:hidden divide-y divide-slate-100">
            @foreach ($logs as $log)
                <article class="p-4 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between font-bold text-charcoal">
                        <span>#{{ $log->id }} · {{ $log->action }}</span>
                        <span class="font-mono text-concrete">{{ substr($log->event_hash, 0, 10) }}</span>
                    </div>
                    <p class="text-concrete">{{ $log->actor?->email ?? 'system' }} · {{ $log->entity_type }} #{{ $log->entity_id ?? '—' }}</p>
                    @if ($log->detail_json)
                        <p class="font-mono text-[11px] text-slate-600 break-all">{{ $log->detail_json }}</p>
                    @endif
                </article>
            @endforeach
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $logs->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
