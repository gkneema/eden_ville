<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Attachment;
use App\Models\Lead;
use App\Models\NewsItem;
use App\Models\NewsSource;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\User;
use App\Services\AccessControlService;
use App\Services\AuditLogger;
use App\Services\NewsFeedService;
use App\Services\VaultFileService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class AdminCrmController extends Controller
{
    public function leads(Request $request): View
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $leadsQuery = Lead::query()
            ->with('assignee')
            ->where('organization_id', $activeOrg->id);

        if ($status !== '' && in_array($status, Lead::STATUSES, true)) {
            $leadsQuery->where('status', $status);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $leadsQuery->where(function (Builder $q) use ($like) {
                $q->where('ref', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('company', 'like', $like);
            });
        }

        $leads = $leadsQuery->orderByDesc('id')->paginate(15)->withQueryString();

        $applications = Application::query()
            ->where('organization_id', $activeOrg->id)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $internalAssignees = User::query()
            ->where('is_active', true)
            ->whereIn('role', User::INTERNAL_ROLES)
            ->whereHas('organizationMemberships', fn (Builder $mq) => $mq
                ->where('organization_id', $activeOrg->id)
                ->where('is_active', true)
                ->whereIn('organization_role', [
                    OrganizationMembership::ROLE_OWNER,
                    OrganizationMembership::ROLE_ADMIN,
                    OrganizationMembership::ROLE_STAFF,
                ]))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        $leadIds = $leads->pluck('id')->all();
        $appIds = $applications->pluck('id')->all();

        $leadAttachments = $leadIds === [] ? collect() : Attachment::query()
            ->where('organization_id', $activeOrg->id)
            ->where('owner_type', 'lead')
            ->whereIn('owner_id', $leadIds)
            ->get()
            ->groupBy('owner_id');

        $appAttachments = $appIds === [] ? collect() : Attachment::query()
            ->where('organization_id', $activeOrg->id)
            ->where('owner_type', 'application')
            ->whereIn('owner_id', $appIds)
            ->get()
            ->groupBy('owner_id');

        return view('admin.leads', [
            'title' => 'CRM Leads & Applications · '.config('efios.site_name'),
            'currentAdmin' => $user,
            'activeOrg' => $activeOrg,
            'leads' => $leads,
            'applications' => $applications,
            'leadAttachments' => $leadAttachments,
            'appAttachments' => $appAttachments,
            'internalAssignees' => $internalAssignees,
            'leadStatuses' => Lead::STATUSES,
            'appStatuses' => Application::STATUSES,
            'filters' => ['status' => $status, 'q' => $search],
        ]);
    }

    public function downloadAttachment(Request $request, Attachment $attachment, VaultFileService $vault, AuditLogger $audit): BinaryFileResponse
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        abort_unless((int) $attachment->organization_id === (int) $activeOrg->id, 404);

        if ($attachment->scan_status !== 'CLEAN') {
            abort(409, 'Attachment download blocked until malware scan status is CLEAN.');
        }

        $audit->record($activeOrg->id, 'attachment.downloaded', $attachment->owner_type, $attachment->owner_id, [
            'attachment_id' => $attachment->id,
            'file' => $attachment->original_name,
        ], $user->id, $request);

        return $vault->streamVerifiedDownload($attachment->stored_name, $attachment->original_name, $attachment->sha256);
    }

    public function rescanAttachment(Request $request, Attachment $attachment, VaultFileService $vault, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        abort_unless((int) $attachment->organization_id === (int) $activeOrg->id, 404);

        $result = $vault->rescanStoredFile($attachment->stored_name);
        if (! empty($result['missing'])) {
            $attachment->update(['scan_status' => 'ERROR', 'scan_checked_at' => null]);

            return back()->withErrors(['attachment' => 'Stored attachment file missing on disk.']);
        }

        if (($result['status'] ?? 'PENDING') === 'PENDING') {
            return back()->withErrors(['attachment' => 'Malware scanner unavailable; attachment remains PENDING.']);
        }

        $attachment->update([
            'scan_status' => $result['status'],
            'scan_checked_at' => $result['checked_at'],
        ]);

        $audit->record($activeOrg->id, 'attachment.scanned', $attachment->owner_type, $attachment->owner_id, [
            'attachment_id' => $attachment->id,
            'scan_status' => $result['status'],
        ], $user->id, $request);

        if ($result['status'] === 'INFECTED') {
            return back()->withErrors(['attachment' => "Malware detected in {$attachment->original_name}; download stays blocked."]);
        }

        return back()->with('status', "Attachment {$attachment->original_name} scanned CLEAN.");
    }

    public function updateLead(Request $request, Lead $lead, AccessControlService $access, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        abort_unless((int) $lead->organization_id === (int) $activeOrg->id, 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in(Lead::STATUSES)],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'follow_up_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);

        $assigneeId = isset($validated['assigned_to']) ? (int) $validated['assigned_to'] : null;
        if ($assigneeId !== null) {
            $assignee = User::query()->find($assigneeId);
            if (! $assignee || ! $access->isOrganizationStaffOrAdmin($assignee, $activeOrg->id)) {
                return back()->withErrors(['assigned_to' => 'Assignee must be an active administrator or staff member in this organization.']);
            }
        }

        $lead->update([
            'status' => $validated['status'],
            'assigned_to' => $assigneeId,
            'follow_up_date' => $validated['follow_up_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $audit->record($activeOrg->id, 'lead.updated', 'lead', $lead->id, [
            'status' => $lead->status,
            'assigned_to' => $assigneeId,
        ], $user->id, $request);

        return back()->with('status', "Updated enquiry {$lead->ref} ({$lead->status}).");
    }

    public function updateApplication(Request $request, Application $application, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        abort_unless((int) $application->organization_id === (int) $activeOrg->id, 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in(Application::STATUSES)],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);

        $application->update([
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $audit->record($activeOrg->id, 'application.updated', 'application', $application->id, [
            'status' => $application->status,
        ], $user->id, $request);

        return back()->with('status', "Updated application {$application->ref}.");
    }

    public function news(Request $request): View
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $sources = NewsSource::query()->orderBy('name')->get();
        $items = NewsItem::query()
            ->with('approver')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.news', [
            'title' => 'News & Editorial Feed Governance · '.config('efios.site_name'),
            'currentAdmin' => $user,
            'activeOrg' => $activeOrg,
            'sources' => $sources,
            'items' => $items,
            'regions' => NewsSource::REGIONS,
            'isOrgAdmin' => app(AccessControlService::class)->isOrganizationAdmin($user, $activeOrg->id),
        ]);
    }

    public function storeNewsSource(Request $request, NewsFeedService $feeds, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'url' => ['required', 'string', 'min:8', 'max:500', 'unique:news_sources,url'],
            'default_region' => ['required', Rule::in(NewsSource::REGIONS)],
        ]);

        try {
            $feeds->assertPublicUrl($validated['url']);
        } catch (Throwable $e) {
            return back()->withErrors(['url' => $e->getMessage()])->withInput();
        }

        $source = NewsSource::query()->create([
            'name' => trim($validated['name']),
            'url' => trim($validated['url']),
            'default_region' => $validated['default_region'],
            'enabled' => $request->boolean('enabled', true),
            'auto_approve' => $request->boolean('auto_approve', false),
            'relevance_filter' => true,
        ]);

        $audit->record($activeOrg->id, 'news_source.created', 'news_source', $source->id, ['url' => $source->url], $user->id, $request);

        return back()->with('status', "Feed source \"{$source->name}\" registered cleanly.");
    }

    public function fetchNewsSource(Request $request, NewsSource $source, NewsFeedService $feeds, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        try {
            $entries = $feeds->fetchSource($source, 15);
        } catch (Throwable $e) {
            $source->update([
                'last_fetched_at' => now(),
                'last_status' => 'error: '.substr($e->getMessage(), 0, 380),
            ]);

            return back()->withErrors(['feed' => 'Feed fetch aborted: '.$e->getMessage()]);
        }

        $inserted = 0;
        DB::transaction(function () use ($source, $entries, &$inserted) {
            foreach ($entries as $entry) {
                $exists = NewsItem::query()
                    ->where('url_hash', $entry['url_hash'])
                    ->orWhere('title_hash', $entry['title_hash'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                NewsItem::query()->create([
                    'source_id' => $source->id,
                    'source_name' => $entry['source_name'],
                    'source_url' => $entry['source_url'],
                    'url' => $entry['url'],
                    'url_hash' => $entry['url_hash'],
                    'title_hash' => $entry['title_hash'],
                    'title' => $entry['title'],
                    'excerpt' => $entry['excerpt'],
                    'summary' => $entry['excerpt'],
                    'region' => $entry['region'],
                    'published_at' => $entry['published_at'],
                    'date_label' => $entry['date_label'],
                    'fetched_at' => now(),
                    'status' => NewsItem::STATUS_PENDING,
                    'origin' => 'feed',
                ]);
                $inserted++;
            }

            $source->update([
                'last_fetched_at' => now(),
                'last_status' => "ok ({$inserted} queued for review)",
            ]);
        });

        $audit->record($activeOrg->id, 'news_source.fetched', 'news_source', $source->id, ['inserted' => $inserted], $user->id, $request);

        return back()->with('status', "Fetched {$source->name}: {$inserted} item(s) added as pending moderation.");
    }

    public function destroyNewsSource(Request $request, NewsSource $source, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $sourceId = $source->id;
        $sourceName = $source->name;

        DB::transaction(function () use ($source) {
            NewsItem::query()->where('source_id', $source->id)->update(['source_id' => null]);
            $source->delete();
        });

        $audit->record($activeOrg->id, 'news_source.deleted', 'news_source', $sourceId, ['name' => $sourceName], $user->id, $request);

        return back()->with('status', "Removed news source \"{$sourceName}\".");
    }

    public function storeNewsItem(Request $request, NewsFeedService $feeds, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:4', 'max:300'],
            'excerpt' => ['required', 'string', 'min:10', 'max:1000'],
            'region' => ['required', Rule::in(NewsSource::REGIONS)],
            'url' => ['nullable', 'string', 'max:500'],
            'date_label' => ['nullable', 'string', 'max:40'],
        ]);

        $rawUrl = trim((string) ($validated['url'] ?? ''));
        $safeUrl = $feeds->sanitizeArticleUrl($rawUrl);
        if ($rawUrl !== '' && $safeUrl === null) {
            return back()->withErrors(['url' => 'Article link must be a valid HTTP or HTTPS URL without embedded credentials.'])->withInput();
        }

        $title = trim($validated['title']);
        $titleHash = hash('sha256', strtolower($title));
        $urlHash = $safeUrl ? hash('sha256', $safeUrl) : hash('sha256', 'staff:'.now()->timestamp.':'.$titleHash);

        $item = NewsItem::query()->create([
            'source_name' => config('edenville.company.legal_name', 'Edenville Constructions Limited'),
            'url' => $safeUrl,
            'url_hash' => $urlHash,
            'title_hash' => $titleHash,
            'title' => $title,
            'excerpt' => trim($validated['excerpt']),
            'summary' => trim($validated['excerpt']),
            'region' => $validated['region'],
            'date_label' => $validated['date_label'] ?? now()->format('F Y'),
            'published_at' => now(),
            'fetched_at' => now(),
            'status' => NewsItem::STATUS_APPROVED,
            'approved_by' => $user->id,
            'approved_at' => now(),
            'origin' => 'staff',
        ]);

        $audit->record($activeOrg->id, 'news_item.created', 'news_item', $item->id, ['title' => $item->title], $user->id, $request);

        return back()->with('status', "Published editorial item \"{$item->title}\".");
    }

    public function updateNewsItemStatus(Request $request, NewsItem $item, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $validated = $request->validate([
            'status' => ['required', Rule::in([NewsItem::STATUS_PENDING, NewsItem::STATUS_APPROVED, NewsItem::STATUS_REJECTED])],
        ]);

        $item->update([
            'status' => $validated['status'],
            'approved_by' => $validated['status'] === NewsItem::STATUS_APPROVED ? $user->id : $item->approved_by,
            'approved_at' => $validated['status'] === NewsItem::STATUS_APPROVED ? now() : $item->approved_at,
        ]);

        $audit->record($activeOrg->id, 'news_item.moderated', 'news_item', $item->id, ['status' => $item->status], $user->id, $request);

        return back()->with('status', "Marked article as {$item->status}.");
    }
}
