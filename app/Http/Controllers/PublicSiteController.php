<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Attachment;
use App\Models\Document;
use App\Models\EmailOutbox;
use App\Models\Lead;
use App\Models\NewsItem;
use App\Models\NewsSource;
use App\Models\Organization;
use App\Services\AuditLogger;
use App\Services\VaultFileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        $approvedNews = NewsItem::query()
            ->approved()
            ->orderByDesc('published_at')
            ->orderByDesc('approved_at')
            ->limit(3)
            ->get();

        return view('public.home', [
            'title' => config('edenville.company.name').' · Design, Build & Engineering',
            'company' => config('edenville.company'),
            'services' => config('edenville.services'),
            'projects' => config('edenville.projects_showcase'),
            'newsItems' => $approvedNews,
        ]);
    }

    public function about(): View
    {
        return view('public.about', [
            'title' => 'About · '.config('edenville.company.name'),
            'company' => config('edenville.company'),
        ]);
    }

    public function servicesIndex(): View
    {
        return view('public.services-index', [
            'title' => 'Services · '.config('edenville.company.name'),
            'company' => config('edenville.company'),
            'services' => config('edenville.services'),
        ]);
    }

    public function serviceDetail(string $slug): View
    {
        $cleanSlug = preg_replace('/\.html$/i', '', trim($slug));
        $services = config('edenville.services', []);

        if (! isset($services[$cleanSlug])) {
            abort(404);
        }

        return view('public.service-detail', [
            'title' => $services[$cleanSlug]['title'].' · '.config('edenville.company.name'),
            'company' => config('edenville.company'),
            'serviceSlug' => $cleanSlug,
            'service' => $services[$cleanSlug],
            'allServices' => $services,
        ]);
    }

    public function projects(): View
    {
        return view('public.projects', [
            'title' => 'Projects & Case Studies · '.config('edenville.company.name'),
            'company' => config('edenville.company'),
            'projects' => config('edenville.projects_showcase'),
        ]);
    }

    public function library(): View
    {
        $publicOrg = $this->resolvePublicOrganization();
        $releasedDocs = collect();

        if ($publicOrg) {
            $releasedDocs = Document::query()
                ->where('organization_id', $publicOrg->id)
                ->where('access_level', 'public')
                ->where('classification', 'PUBLIC')
                ->where('status', 'FOR CONSTRUCTION')
                ->where('approval_state', 'RELEASED')
                ->where('scan_status', 'CLEAN')
                ->orderByDesc('issue_date')
                ->orderByDesc('id')
                ->limit(30)
                ->get();
        }

        return view('public.library', [
            'title' => 'Technical Library · '.config('edenville.company.name'),
            'company' => config('edenville.company'),
            'documents' => config('edenville.library_documents'),
            'releasedDocuments' => $releasedDocs,
        ]);
    }

    public function apiDocuments(): JsonResponse
    {
        $publicOrg = $this->resolvePublicOrganization();
        if (! $publicOrg) {
            return response()->json(['documents' => []]);
        }

        $docs = Document::query()
            ->where('organization_id', $publicOrg->id)
            ->where('access_level', 'public')
            ->where('classification', 'PUBLIC')
            ->where('status', 'FOR CONSTRUCTION')
            ->where('approval_state', 'RELEASED')
            ->where('scan_status', 'CLEAN')
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->get(['id', 'title', 'doc_number', 'revision', 'status', 'issue_date', 'description', 'size_bytes']);

        return response()->json(['documents' => $docs]);
    }

    public function downloadPublicDocument(Document $document, VaultFileService $vault): BinaryFileResponse
    {
        $publicOrg = $this->resolvePublicOrganization();
        if (
            ! $publicOrg
            || (int) $document->organization_id !== (int) $publicOrg->id
            || $document->access_level !== 'public'
            || $document->classification !== 'PUBLIC'
            || $document->status !== 'FOR CONSTRUCTION'
            || $document->approval_state !== 'RELEASED'
            || $document->scan_status !== 'CLEAN'
        ) {
            abort(404, 'Document not found.');
        }

        return $vault->streamVerifiedDownload($document->stored_name, $document->original_name, $document->sha256);
    }

    public function downloadLibraryPdf(string $slug): BinaryFileResponse
    {
        $docs = collect(config('edenville.library_documents', []));
        $matched = $docs->firstWhere('slug', trim($slug));

        if (! is_array($matched) || empty($matched['file'])) {
            abort(404);
        }

        $safeFile = basename((string) $matched['file']);
        $fullPath = storage_path('app/library/'.$safeFile);

        if (! is_file($fullPath)) {
            abort(404);
        }

        return response()->download($fullPath, $safeFile, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function insights(): View
    {
        return view('public.insights', [
            'title' => 'Industry Insights · '.config('edenville.company.name'),
            'company' => config('edenville.company'),
        ]);
    }

    public function news(Request $request): View
    {
        $region = strtolower(trim((string) $request->query('region', 'all')));

        $query = NewsItem::query()
            ->approved()
            ->orderByDesc('published_at')
            ->orderByDesc('approved_at');

        if ($region !== 'all' && in_array($region, NewsSource::REGIONS, true)) {
            $query->where('region', $region);
        } else {
            $region = 'all';
        }

        return view('public.news', [
            'title' => 'Construction News · '.config('edenville.company.name'),
            'company' => config('edenville.company'),
            'newsItems' => $query->limit(30)->get(),
            'activeRegion' => $region,
            'regions' => NewsSource::REGIONS,
        ]);
    }

    public function apiNews(Request $request): JsonResponse
    {
        $region = strtolower(trim((string) $request->query('region', 'all')));
        $limit = max(1, min(50, (int) $request->query('limit', 20)));

        $query = NewsItem::query()
            ->approved()
            ->orderByDesc('published_at')
            ->orderByDesc('approved_at');

        if ($region !== 'all' && in_array($region, NewsSource::REGIONS, true)) {
            $query->where('region', $region);
        }

        return response()->json([
            'items' => $query->limit($limit)->get([
                'id', 'title', 'excerpt', 'region', 'url', 'source_name', 'date_label', 'published_at', 'approved_at',
            ]),
        ]);
    }

    public function procurement(): View
    {
        return view('public.procurement', [
            'title' => 'Procurement & Prequalification · '.config('edenville.company.name'),
            'company' => config('edenville.company'),
        ]);
    }

    public function quality(): View
    {
        return view('public.quality', [
            'title' => 'Quality, Safety & Sustainability · '.config('edenville.company.name'),
            'company' => config('edenville.company'),
        ]);
    }

    public function careers(): View
    {
        return view('public.careers', [
            'title' => 'Careers · '.config('edenville.company.name'),
            'company' => config('edenville.company'),
            'careerAreas' => Application::CAREER_AREAS,
        ]);
    }

    public function contact(): View
    {
        return view('public.contact', [
            'title' => 'Start a Project · '.config('edenville.company.name'),
            'company' => config('edenville.company'),
            'categories' => array_values(array_diff(Lead::CATEGORIES, ['Materials / packages'])),
            'projectTypes' => Lead::PROJECT_TYPES,
            'stages' => Lead::STAGES,
            'services' => config('edenville.services'),
        ]);
    }

    public function shop(): View
    {
        return view('public.shop', [
            'title' => 'Packages & Materials Quote Catalog · '.config('edenville.company.name'),
            'company' => config('edenville.company'),
            'catalog' => config('edenville.shop_catalog'),
        ]);
    }

    public function privacyTerms(): View
    {
        return view('public.privacy-terms', [
            'title' => 'Privacy & Terms · '.config('edenville.company.name'),
            'company' => config('edenville.company'),
        ]);
    }

    public function submitLead(Request $request, AuditLogger $audit, VaultFileService $vault): JsonResponse|RedirectResponse
    {
        $publicOrg = $this->resolvePublicOrganization();
        if (! $publicOrg) {
            return $this->unavailableResponse($request);
        }

        // Silent honeypot for automated bots
        if (trim((string) $request->input('website', '')) !== '') {
            $fakeRef = 'ENQ-'.strtoupper(Str::random(6));
            if ($request->expectsJson()) {
                return response()->json(['ref' => $fakeRef], 201);
            }

            return back()->with('status', "Thank you. Reference {$fakeRef} received.");
        }

        $maxFiles = max(1, (int) config('efios.max_files', 8));
        $validated = $request->validate([
            'category' => ['required', Rule::in(Lead::CATEGORIES)],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'location' => ['nullable', 'string', 'max:160'],
            'project_type' => ['required', Rule::in(Lead::PROJECT_TYPES)],
            'stage' => ['required', Rule::in(Lead::STAGES)],
            'budget' => ['nullable', 'string', 'max:80'],
            'services' => ['nullable', 'array', 'max:12'],
            'services.*' => ['string', 'max:60'],
            'description' => ['required', 'string', 'min:10', 'max:4000'],
            'attachments' => ['nullable', 'array', "max:{$maxFiles}"],
            'attachments.*' => ['file'],
            'consent' => ['accepted'],
        ], [
            'consent.accepted' => 'Explicit consent to the Privacy Policy is required before submitting your enquiry.',
        ]);

        $ref = 'ENQ-'.strtoupper(Str::random(6));
        $ipHash = hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));
        $storedNames = [];

        try {
            $lead = DB::transaction(function () use ($publicOrg, $ref, $validated, $ipHash, $request, $vault, &$storedNames) {
                $lead = Lead::query()->create([
                    'organization_id' => $publicOrg->id,
                    'ref' => $ref,
                    'source' => 'website',
                    'category' => $validated['category'],
                    'name' => trim($validated['name']),
                    'company' => $validated['company'] ?? null,
                    'email' => strtolower(trim($validated['email'])),
                    'phone' => $validated['phone'] ?? null,
                    'whatsapp' => $validated['whatsapp'] ?? null,
                    'location' => $validated['location'] ?? null,
                    'project_type' => $validated['project_type'],
                    'stage' => $validated['stage'],
                    'budget' => $validated['budget'] ?? null,
                    'services_json' => json_encode(array_values($validated['services'] ?? [])),
                    'description' => trim($validated['description']),
                    'status' => 'NEW',
                    'consent_at' => now(),
                    'consent_version' => (string) config('efios.privacy_version', 'draft-2026-12'),
                    'ip_hash' => $ipHash,
                    'referrer' => Str::limit((string) $request->headers->get('referer', ''), 300, ''),
                ]);

                foreach ($request->file('attachments', []) as $uploaded) {
                    $meta = $vault->storeUpload($uploaded, 'lead', $lead->id, 'attachments');
                    $storedNames[] = $meta['stored_name'];
                    Attachment::query()->create([
                        'organization_id' => $publicOrg->id,
                        'owner_type' => 'lead',
                        'owner_id' => $lead->id,
                        'original_name' => $meta['original_name'],
                        'stored_name' => $meta['stored_name'],
                        'mime_type' => $meta['mime_type'],
                        'size_bytes' => $meta['size_bytes'],
                        'sha256' => $meta['sha256'],
                        'scan_status' => $meta['scan_status'],
                        'scan_checked_at' => $meta['scan_checked_at'],
                    ]);
                }

                EmailOutbox::query()->create([
                    'organization_id' => $publicOrg->id,
                    'recipient_json' => json_encode([config('edenville.company.email')]),
                    'subject' => "Project enquiry — {$ref}",
                    'body' => "Category: {$lead->category}\nName: {$lead->name}\nProject Type: {$lead->project_type}\nStage: {$lead->stage}\n",
                    'reply_to' => $lead->email,
                    'status' => EmailOutbox::STATUS_PENDING,
                ]);

                return $lead;
            });
        } catch (\Throwable $e) {
            foreach ($storedNames as $stored) {
                $vault->deleteStoredFile($stored);
            }
            throw $e;
        }

        $audit->record($publicOrg->id, 'lead.created', 'lead', $lead->id, ['ref' => $ref, 'category' => $lead->category], null, $request);

        if ($request->expectsJson()) {
            return response()->json(['ref' => $ref, 'receivedAt' => now()->toIso8601String()], 201);
        }

        return redirect()->route('contact')->with('status', "Enquiry received cleanly. Your reference is {$ref}.");
    }

    public function submitQuote(Request $request, AuditLogger $audit): JsonResponse|RedirectResponse
    {
        $publicOrg = $this->resolvePublicOrganization();
        if (! $publicOrg) {
            return $this->unavailableResponse($request);
        }

        if (trim((string) $request->input('website', '')) !== '') {
            $fakeRef = 'SHOP-'.strtoupper(Str::random(6));
            if ($request->expectsJson()) {
                return response()->json(['ref' => $fakeRef], 201);
            }

            return back()->with('status', "Quote reference {$fakeRef} queued.");
        }

        $catalogById = collect(config('edenville.shop_catalog', []))->keyBy('id');

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'item_ids' => ['required', 'array', 'min:1', 'max:20'],
            'item_ids.*' => ['required', 'string', Rule::in($catalogById->keys()->all())],
            'notes' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ], [
            'item_ids.required' => 'Select at least one package or material item for quotation.',
            'consent.accepted' => 'Please confirm privacy consent before requesting a quotation.',
        ]);

        $resolvedItems = collect($validated['item_ids'])
            ->map(fn (string $id) => $catalogById[$id]['name'])
            ->values()
            ->all();

        $ref = 'SHOP-'.strtoupper(Str::random(6));
        $ipHash = hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));

        $lead = DB::transaction(function () use ($publicOrg, $ref, $validated, $resolvedItems, $ipHash, $request) {
            $lead = Lead::query()->create([
                'organization_id' => $publicOrg->id,
                'ref' => $ref,
                'source' => 'shop',
                'category' => 'Materials / packages',
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'phone' => $validated['phone'] ?? null,
                'items_json' => json_encode($resolvedItems),
                'description' => trim((string) ($validated['notes'] ?? 'Quote request submitted from packages & materials catalog.')),
                'status' => 'NEW',
                'consent_at' => now(),
                'consent_version' => (string) config('efios.privacy_version', 'draft-2026-12'),
                'ip_hash' => $ipHash,
                'referrer' => Str::limit((string) $request->headers->get('referer', ''), 300, ''),
            ]);

            EmailOutbox::query()->create([
                'organization_id' => $publicOrg->id,
                'recipient_json' => json_encode([config('edenville.company.email')]),
                'subject' => "Quote request — {$ref}",
                'body' => "Items requested: ".implode(', ', $resolvedItems)."\n",
                'reply_to' => $lead->email,
                'status' => EmailOutbox::STATUS_PENDING,
            ]);

            return $lead;
        });

        $audit->record($publicOrg->id, 'quote.created', 'lead', $lead->id, ['ref' => $ref, 'count' => count($resolvedItems)], null, $request);

        if ($request->expectsJson()) {
            return response()->json(['ref' => $ref], 201);
        }

        return redirect()->route('shop')->with('status', "Quote request queued cleanly under reference {$ref}.");
    }

    public function submitApplication(Request $request, AuditLogger $audit, VaultFileService $vault): JsonResponse|RedirectResponse
    {
        $publicOrg = $this->resolvePublicOrganization();
        if (! $publicOrg) {
            return $this->unavailableResponse($request);
        }

        if (trim((string) $request->input('website', '')) !== '') {
            $fakeRef = 'APP-'.strtoupper(Str::random(6));
            if ($request->expectsJson()) {
                return response()->json(['ref' => $fakeRef], 201);
            }

            return back()->with('status', "Application {$fakeRef} logged.");
        }

        $maxFiles = max(1, (int) config('efios.max_files', 8));
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'area' => ['required', Rule::in(Application::CAREER_AREAS)],
            'cover_note' => ['required', 'string', 'min:10', 'max:4000'],
            'attachments' => ['nullable', 'array', "max:{$maxFiles}"],
            'attachments.*' => ['file'],
            'consent' => ['accepted'],
        ], [
            'consent.accepted' => 'Explicit privacy consent is required for career applications.',
        ]);

        $ref = 'APP-'.strtoupper(Str::random(6));
        $ipHash = hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));
        $storedNames = [];

        try {
            $appRecord = DB::transaction(function () use ($publicOrg, $ref, $validated, $ipHash, $request, $vault, &$storedNames) {
                $app = Application::query()->create([
                    'organization_id' => $publicOrg->id,
                    'ref' => $ref,
                    'name' => trim($validated['name']),
                    'email' => strtolower(trim($validated['email'])),
                    'phone' => $validated['phone'] ?? null,
                    'area' => $validated['area'],
                    'cover_note' => trim($validated['cover_note']),
                    'status' => 'NEW',
                    'consent_at' => now(),
                    'consent_version' => (string) config('efios.privacy_version', 'draft-2026-12'),
                    'ip_hash' => $ipHash,
                ]);

                foreach ($request->file('attachments', []) as $uploaded) {
                    $meta = $vault->storeUpload($uploaded, 'application', $app->id, 'attachments');
                    $storedNames[] = $meta['stored_name'];
                    Attachment::query()->create([
                        'organization_id' => $publicOrg->id,
                        'owner_type' => 'application',
                        'owner_id' => $app->id,
                        'original_name' => $meta['original_name'],
                        'stored_name' => $meta['stored_name'],
                        'mime_type' => $meta['mime_type'],
                        'size_bytes' => $meta['size_bytes'],
                        'sha256' => $meta['sha256'],
                        'scan_status' => $meta['scan_status'],
                        'scan_checked_at' => $meta['scan_checked_at'],
                    ]);
                }

                EmailOutbox::query()->create([
                    'organization_id' => $publicOrg->id,
                    'recipient_json' => json_encode([config('edenville.company.email')]),
                    'subject' => "Application — {$app->area} — {$ref}",
                    'body' => "Applicant: {$app->name}\nDiscipline: {$app->area}\n",
                    'reply_to' => $app->email,
                    'status' => EmailOutbox::STATUS_PENDING,
                ]);

                return $app;
            });
        } catch (\Throwable $e) {
            foreach ($storedNames as $stored) {
                $vault->deleteStoredFile($stored);
            }
            throw $e;
        }

        $audit->record($publicOrg->id, 'application.created', 'application', $appRecord->id, ['ref' => $ref, 'area' => $appRecord->area], null, $request);

        if ($request->expectsJson()) {
            return response()->json(['ref' => $ref], 201);
        }

        return redirect()->route('careers')->with('status', "Application recorded cleanly under reference {$ref}.");
    }

    private function resolvePublicOrganization(): ?Organization
    {
        return Organization::query()
            ->active()
            ->where('slug', config('efios.public_organization_slug', 'edenville-constructions'))
            ->first();
    }

    private function unavailableResponse(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'error' => ['code' => 'public_organization_unavailable', 'message' => 'Public enquiry intake is unavailable.'],
            ], 503);
        }

        abort(503, 'The public receiving organization is currently unavailable.');
    }
}
