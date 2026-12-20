<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentApprovalEvent;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use App\Services\AccessControlService;
use App\Services\AuditLogger;
use App\Services\MalwareScannerService;
use App\Services\VaultFileService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class DocumentVaultController extends Controller
{
    public function index(Request $request, AccessControlService $access): View
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $status = trim((string) $request->query('status', ''));
        $classification = trim((string) $request->query('classification', ''));
        $projectId = (int) $request->query('project_id', 0);

        $query = Document::query()
            ->with(['project', 'uploader', 'reviewer', 'approver', 'releaser'])
            ->where('organization_id', $activeOrg->id);

        if ($status !== '' && in_array($status, Document::STATUSES, true)) {
            $query->where('status', $status);
        }

        if ($classification !== '' && in_array($classification, Document::CLASSIFICATIONS, true)) {
            $query->where('classification', $classification);
        }

        if ($projectId > 0) {
            $query->where('project_id', $projectId);
        }

        $documents = $query->orderByDesc('updated_at')->orderByDesc('id')->paginate(15)->withQueryString();
        $projects = Project::query()->where('organization_id', $activeOrg->id)->orderBy('code')->get();
        $supersedeCandidates = Document::query()
            ->where('organization_id', $activeOrg->id)
            ->whereNotIn('status', ['SUPERSEDED', 'ARCHIVED'])
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'doc_number', 'revision', 'title']);

        return view('admin.documents.index', [
            'title' => 'Controlled Document Vault · '.config('efios.site_name'),
            'currentAdmin' => $user,
            'activeOrg' => $activeOrg,
            'documents' => $documents,
            'projects' => $projects,
            'supersedeCandidates' => $supersedeCandidates,
            'statuses' => Document::STATUSES,
            'accessLevels' => Document::ACCESS_LEVELS,
            'classifications' => Document::CLASSIFICATIONS,
            'documentTypes' => Document::DOCUMENT_TYPES,
            'filters' => [
                'status' => $status,
                'classification' => $classification,
                'project_id' => $projectId,
            ],
        ]);
    }

    public function store(Request $request, AccessControlService $access, VaultFileService $vault, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $docNumber = strtoupper(trim((string) $request->input('doc_number', '')));
        $revision = strtoupper(trim((string) $request->input('revision', '')));

        $validated = validator(array_merge($request->all(), [
            'doc_number' => $docNumber,
            'revision' => $revision,
        ]), [
            'title' => ['required', 'string', 'min:2', 'max:200'],
            'doc_number' => ['required', 'string', 'min:1', 'max:60'],
            'revision' => ['required', 'string', 'min:1', 'max:20'],
            'document_type' => ['required', Rule::in(Document::DOCUMENT_TYPES)],
            'access_level' => ['required', Rule::in(Document::ACCESS_LEVELS)],
            'classification' => ['required', Rule::in(Document::CLASSIFICATIONS)],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'supersedes_id' => ['nullable', 'integer', 'exists:documents,id'],
            'issue_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'file' => ['required', 'file'],
        ])->validate();

        $projectId = isset($validated['project_id']) ? (int) $validated['project_id'] : null;
        if ($validated['access_level'] !== 'internal' && $validated['access_level'] !== 'public' && $projectId === null) {
            throw ValidationException::withMessages([
                'project_id' => 'Client, consultant, supplier, and other external documents must belong to a specific project.',
            ]);
        }

        if ($validated['access_level'] === 'public' && $validated['classification'] !== 'PUBLIC') {
            throw ValidationException::withMessages([
                'classification' => 'Public documents must carry PUBLIC classification.',
            ]);
        }

        $targetOrgId = $activeOrg->id;
        if ($projectId !== null) {
            $project = Project::query()->findOrFail($projectId);
            if (! $access->canAccessProject($user, $project) || (int) $project->organization_id !== (int) $activeOrg->id) {
                abort(404, 'Project not found inside active organization.');
            }
            $targetOrgId = $project->organization_id;
        }

        if (Document::query()->where('organization_id', $targetOrgId)->where('doc_number', $docNumber)->where('revision', $revision)->exists()) {
            throw ValidationException::withMessages([
                'revision' => 'That document number and revision already exist in this organization.',
            ]);
        }

        $supersededDoc = null;
        if (! empty($validated['supersedes_id'])) {
            $supersededDoc = Document::query()->findOrFail((int) $validated['supersedes_id']);
            if (
                $supersededDoc->doc_number !== $docNumber
                || (int) $supersededDoc->organization_id !== (int) $targetOrgId
                || $supersededDoc->project_id !== $projectId
            ) {
                throw ValidationException::withMessages([
                    'supersedes_id' => 'Superseded document must share the same document number, project, and organization.',
                ]);
            }
            if (in_array($supersededDoc->status, ['SUPERSEDED', 'ARCHIVED'], true)) {
                throw ValidationException::withMessages([
                    'supersedes_id' => 'An archived or already superseded document cannot be superseded again.',
                ]);
            }
        }

        $meta = $vault->storeUpload($request->file('file'), 'document', $targetOrgId, 'file');

        try {
            $document = DB::transaction(function () use ($targetOrgId, $projectId, $validated, $docNumber, $revision, $user, $meta, $supersededDoc) {
                $doc = Document::query()->create([
                    'organization_id' => $targetOrgId,
                    'project_id' => $projectId,
                    'title' => trim($validated['title']),
                    'doc_number' => $docNumber,
                    'revision' => $revision,
                    'document_type' => $validated['document_type'],
                    'status' => 'DRAFT',
                    'approval_state' => 'DRAFT',
                    'access_level' => $validated['access_level'],
                    'classification' => $validated['classification'],
                    'prepared_by' => $user->name,
                    'uploaded_by' => $user->id,
                    'issue_date' => $validated['issue_date'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'original_name' => $meta['original_name'],
                    'stored_name' => $meta['stored_name'],
                    'mime_type' => $meta['mime_type'],
                    'size_bytes' => $meta['size_bytes'],
                    'sha256' => $meta['sha256'],
                    'scan_status' => $meta['scan_status'],
                    'scan_checked_at' => $meta['scan_checked_at'],
                ]);

                if ($supersededDoc) {
                    $this->appendEvent($supersededDoc->id, $user->id, 'RECALLED', $supersededDoc->status, 'SUPERSEDED', "Superseded by document {$doc->id}");
                    $supersededDoc->update([
                        'status' => 'SUPERSEDED',
                        'superseded_by' => $doc->id,
                    ]);
                }

                return $doc;
            });
        } catch (Throwable $e) {
            $vault->deleteStoredFile($meta['stored_name']);
            throw $e;
        }

        $audit->record($targetOrgId, 'document.uploaded', 'document', $document->id, [
            'doc_number' => $document->doc_number,
            'revision' => $document->revision,
            'scan_status' => $document->scan_status,
        ], $user->id, $request);

        return redirect()
            ->route('vault.documents.show', $document)
            ->with('status', "Uploaded {$document->doc_number} rev {$document->revision} cleanly (scan: {$document->scan_status}).");
    }

    public function show(Request $request, Document $document, AccessControlService $access): View
    {
        $user = $request->user();
        if (! $access->canWorkflowInspectDocument($user, $document)) {
            abort(404, 'Document not found or access is not permitted.');
        }

        $document->load(['organization', 'project', 'uploader', 'reviewer', 'approver', 'releaser', 'events.actor']);
        $activeOrg = $access->resolveActiveOrganization($user, $request);

        $eligibleReviewers = collect();
        if (in_array($user->role, User::INTERNAL_ROLES, true)) {
            $candidates = User::query()
                ->where('is_active', true)
                ->where('id', '!=', $document->uploaded_by)
                ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_STAFF, User::ROLE_CONSULTANT, User::ROLE_PROJECT_MANAGER])
                ->orderBy('name')
                ->get();

            $eligibleReviewers = $candidates->filter(fn (User $candidate) => $access->isEligibleDocumentReviewer($candidate, $document))->values();
        }

        return view('vault.show', [
            'title' => "{$document->doc_number} rev {$document->revision} · Controlled Vault",
            'currentAdmin' => $user,
            'activeOrg' => $activeOrg,
            'document' => $document,
            'eligibleReviewers' => $eligibleReviewers,
            'chainVerified' => DocumentApprovalEvent::verifyChainForDocument($document->id),
            'canDownload' => $access->canAccessDocument($user, $document),
            'canReviewDownload' => in_array($document->approval_state, ['SUBMITTED', 'IN_REVIEW'], true)
                && (int) $document->review_user_id === (int) $user->id
                && $document->scan_status === 'CLEAN',
        ]);
    }

    public function updateMetadata(Request $request, Document $document, AccessControlService $access, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        if (! $access->canWorkflowInspectDocument($user, $document) || ! in_array($user->role, User::INTERNAL_ROLES, true)) {
            abort(404);
        }

        if (! in_array($document->approval_state, ['DRAFT', 'CHANGES_REQUIRED'], true)) {
            return back()->withErrors(['document' => 'Document metadata is locked after submission. Upload a new revision instead.']);
        }

        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:1000'],
            'access_level' => ['required', Rule::in(Document::ACCESS_LEVELS)],
            'classification' => ['required', Rule::in(Document::CLASSIFICATIONS)],
        ]);

        if ($validated['access_level'] !== 'internal' && $validated['access_level'] !== 'public' && $document->project_id === null) {
            return back()->withErrors(['access_level' => 'External-access documents require a linked project.']);
        }

        if ($validated['access_level'] === 'public' && $validated['classification'] !== 'PUBLIC') {
            return back()->withErrors(['classification' => 'Public access requires PUBLIC classification.']);
        }

        $document->update([
            'description' => $validated['description'] ?? null,
            'access_level' => $validated['access_level'],
            'classification' => $validated['classification'],
        ]);

        $audit->record($document->organization_id, 'document.metadata_updated', 'document', $document->id, [], $user->id, $request);

        return back()->with('status', 'Document metadata saved.');
    }

    public function rescan(Request $request, Document $document, AccessControlService $access, VaultFileService $vault, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        if (! $access->canWorkflowInspectDocument($user, $document) || ! in_array($user->role, User::INTERNAL_ROLES, true)) {
            abort(404);
        }

        $result = $vault->rescanStoredFile($document->stored_name);
        if (! empty($result['missing'])) {
            $document->update(['scan_status' => 'ERROR', 'scan_checked_at' => null]);

            return back()->withErrors(['scan' => 'Stored vault file is missing; checksum scan failed.']);
        }

        if (($result['status'] ?? 'PENDING') === 'PENDING') {
            return back()->withErrors(['scan' => 'ClamAV scanner unavailable; document scan remains PENDING.']);
        }

        $document->update([
            'scan_status' => $result['status'],
            'scan_checked_at' => $result['checked_at'],
        ]);

        $audit->record($document->organization_id, 'document.scanned', 'document', $document->id, ['scan_status' => $result['status']], $user->id, $request);

        if ($result['status'] === 'INFECTED') {
            return back()->withErrors(['scan' => 'Malware detected in file; quarantined from review and downloads.']);
        }

        return back()->with('status', "Scan result: {$result['status']}.");
    }

    public function submit(Request $request, Document $document, AccessControlService $access, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        if (! $access->canWorkflowInspectDocument($user, $document) || ! in_array($user->role, User::INTERNAL_ROLES, true)) {
            abort(404);
        }

        if (! in_array($document->approval_state, ['DRAFT', 'CHANGES_REQUIRED'], true)) {
            return back()->withErrors(['workflow' => 'Only DRAFT or CHANGES_REQUIRED documents can be submitted for review.']);
        }

        if ($document->scan_status !== 'CLEAN') {
            return back()->withErrors(['workflow' => 'A CLEAN malware scan is required before submitting a document for review.']);
        }

        $comments = substr(trim((string) $request->input('comments', '')), 0, 1000);

        DB::transaction(function () use ($document, $user, $comments) {
            $affected = Document::query()
                ->where('id', $document->id)
                ->whereIn('approval_state', ['DRAFT', 'CHANGES_REQUIRED'])
                ->where('scan_status', 'CLEAN')
                ->update([
                    'status' => 'FOR REVIEW',
                    'approval_state' => 'SUBMITTED',
                    'review_user_id' => null,
                    'reviewed_by' => null,
                    'updated_at' => now(),
                ]);

            if ($affected !== 1) {
                abort(409, 'Document state or scan status changed concurrently; reload and retry.');
            }

            $this->appendEvent($document->id, $user->id, 'SUBMITTED', $document->status, 'FOR REVIEW', $comments !== '' ? $comments : null);
        });

        $audit->record($document->organization_id, 'document.submitted', 'document', $document->id, [], $user->id, $request);

        return back()->with('status', 'Document submitted for independent review.');
    }

    public function assignReviewer(Request $request, Document $document, AccessControlService $access, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        if (! $access->canWorkflowInspectDocument($user, $document) || ! in_array($user->role, User::INTERNAL_ROLES, true)) {
            abort(404);
        }

        if ($document->approval_state !== 'SUBMITTED') {
            return back()->withErrors(['workflow' => 'A reviewer can only be assigned when approval state is SUBMITTED.']);
        }

        $validated = $request->validate([
            'reviewer_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $reviewerId = (int) $validated['reviewer_user_id'];
        if ($reviewerId === (int) $document->uploaded_by) {
            return back()->withErrors(['reviewer_user_id' => 'Four-eyes rule: the uploader cannot be assigned as reviewer.']);
        }

        $candidate = User::query()->findOrFail($reviewerId);
        if (! $access->isEligibleDocumentReviewer($candidate, $document)) {
            return back()->withErrors(['reviewer_user_id' => 'Reviewer must be active and hold compatible organization or project permissions for this classification.']);
        }

        DB::transaction(function () use ($document, $user, $reviewerId) {
            $affected = Document::query()
                ->where('id', $document->id)
                ->where('approval_state', 'SUBMITTED')
                ->update([
                    'review_user_id' => $reviewerId,
                    'updated_at' => now(),
                ]);

            if ($affected !== 1) {
                abort(409, 'Document state changed concurrently while assigning reviewer.');
            }

            $this->appendEvent($document->id, $user->id, 'REVIEWER_ASSIGNED', $document->status, $document->status, "Reviewer user ID: {$reviewerId}");
        });

        $audit->record($document->organization_id, 'document.reviewer_assigned', 'document', $document->id, ['reviewer' => $reviewerId], $user->id, $request);

        return back()->with('status', "Assigned {$candidate->name} as independent reviewer.");
    }

    public function startReview(Request $request, Document $document, AccessControlService $access, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        if (! $access->canWorkflowInspectDocument($user, $document)) {
            abort(404);
        }

        if (! in_array($user->role, [User::ROLE_ADMIN, User::ROLE_STAFF, User::ROLE_CONSULTANT, User::ROLE_PROJECT_MANAGER], true)) {
            abort(403, 'Workflow reviewer authority required.');
        }

        if ($document->approval_state !== 'SUBMITTED') {
            return back()->withErrors(['workflow' => 'Document must be SUBMITTED before review can start.']);
        }

        if ((int) $document->uploaded_by === (int) $user->id) {
            abort(403, 'Four-eyes rule: the uploader cannot review their own document.');
        }

        if ($document->review_user_id !== null && (int) $document->review_user_id !== (int) $user->id) {
            abort(403, 'This document is assigned to a different reviewer.');
        }

        DB::transaction(function () use ($document, $user) {
            $affected = Document::query()
                ->where('id', $document->id)
                ->where('approval_state', 'SUBMITTED')
                ->where('uploaded_by', '!=', $user->id)
                ->where(fn (Builder $q) => $q->whereNull('review_user_id')->orWhere('review_user_id', $user->id))
                ->update([
                    'approval_state' => 'IN_REVIEW',
                    'review_user_id' => $user->id,
                    'reviewed_by' => $user->name,
                    'updated_at' => now(),
                ]);

            if ($affected !== 1) {
                abort(409, 'Document review state changed concurrently.');
            }

            $this->appendEvent($document->id, $user->id, 'STARTED_REVIEW', $document->status, 'IN_REVIEW', null);
        });

        $audit->record($document->organization_id, 'document.review_started', 'document', $document->id, [], $user->id, $request);

        return back()->with('status', 'Review started cleanly.');
    }

    public function decideReview(Request $request, Document $document, AccessControlService $access, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        if (! $access->canWorkflowInspectDocument($user, $document)) {
            abort(404);
        }

        if ($document->approval_state !== 'IN_REVIEW' || (int) $document->review_user_id !== (int) $user->id) {
            abort(403, 'Only the active assigned reviewer may record this decision.');
        }

        if ((int) $document->uploaded_by === (int) $user->id) {
            abort(403, 'Four-eyes rule: uploader cannot decide their own review.');
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['APPROVE', 'REQUEST_CHANGES', 'REJECT'])],
            'comments' => ['nullable', 'string', 'max:2000'],
        ]);

        $decision = $validated['decision'];
        $actionMap = ['APPROVE' => 'APPROVED', 'REQUEST_CHANGES' => 'REQUESTED_CHANGES', 'REJECT' => 'REJECTED'];
        $stateMap = ['APPROVE' => 'APPROVED', 'REQUEST_CHANGES' => 'CHANGES_REQUIRED', 'REJECT' => 'REJECTED'];
        $statusMap = ['APPROVE' => 'FOR APPROVAL', 'REQUEST_CHANGES' => 'FOR REVIEW', 'REJECT' => 'DRAFT'];

        $nextAction = $actionMap[$decision];
        $nextState = $stateMap[$decision];
        $nextStatus = $statusMap[$decision];
        $comments = isset($validated['comments']) && trim($validated['comments']) !== '' ? trim($validated['comments']) : null;

        DB::transaction(function () use ($document, $user, $decision, $nextAction, $nextState, $nextStatus, $comments) {
            $isApproved = $decision === 'APPROVE';

            $affected = Document::query()
                ->where('id', $document->id)
                ->where('approval_state', 'IN_REVIEW')
                ->where('review_user_id', $user->id)
                ->where('uploaded_by', '!=', $user->id)
                ->update([
                    'status' => $nextStatus,
                    'approval_state' => $nextState,
                    'approved_user_id' => $isApproved ? $user->id : null,
                    'approved_by' => $isApproved ? $user->name : null,
                    'review_user_id' => $isApproved ? $user->id : null,
                    'reviewed_by' => $isApproved ? $user->name : null,
                    'updated_at' => now(),
                ]);

            if ($affected !== 1) {
                abort(409, 'Document review state changed concurrently.');
            }

            $this->appendEvent($document->id, $user->id, $nextAction, $document->status, $nextStatus, $comments);
        });

        $audit->record($document->organization_id, 'document.'.strtolower($nextAction), 'document', $document->id, [], $user->id, $request);

        return back()->with('status', "Recorded review decision: {$nextState}.");
    }

    public function release(Request $request, Document $document, AccessControlService $access, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        if (! $access->canWorkflowInspectDocument($user, $document)) {
            abort(404);
        }

        if (! in_array($user->role, [User::ROLE_ADMIN, User::ROLE_STAFF, User::ROLE_PROJECT_MANAGER], true)) {
            abort(403, 'Release authority required.');
        }

        $validated = $request->validate([
            'issue_status' => ['required', Rule::in(['FOR TENDER', 'FOR CONSTRUCTION'])],
            'comments' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($document->approval_state !== 'APPROVED') {
            return back()->withErrors(['workflow' => 'A separately recorded reviewer approval is required before release.']);
        }

        if ($document->scan_status !== 'CLEAN') {
            return back()->withErrors(['workflow' => 'Document must hold a CLEAN malware scan before release.']);
        }

        if (in_array((int) $user->id, [(int) $document->uploaded_by, (int) $document->approved_user_id], true)) {
            abort(403, 'Four-eyes rule: uploader and document approver cannot perform final release.');
        }

        $issueStatus = $validated['issue_status'];
        $comments = isset($validated['comments']) && trim($validated['comments']) !== '' ? trim($validated['comments']) : null;

        DB::transaction(function () use ($document, $user, $issueStatus, $comments) {
            $affected = Document::query()
                ->where('id', $document->id)
                ->where('approval_state', 'APPROVED')
                ->where('scan_status', 'CLEAN')
                ->where('uploaded_by', '!=', $user->id)
                ->where('approved_user_id', '!=', $user->id)
                ->update([
                    'status' => $issueStatus,
                    'approval_state' => 'RELEASED',
                    'released_user_id' => $user->id,
                    'updated_at' => now(),
                ]);

            if ($affected !== 1) {
                abort(409, 'Document approval or scan state changed; reload before releasing.');
            }

            $this->appendEvent($document->id, $user->id, 'RELEASED', $document->status, $issueStatus, $comments);
        });

        $audit->record($document->organization_id, 'document.released', 'document', $document->id, ['issue_status' => $issueStatus], $user->id, $request);

        return back()->with('status', "Document released cleanly as {$issueStatus}.");
    }

    public function download(Request $request, Document $document, AccessControlService $access, VaultFileService $vault, AuditLogger $audit): BinaryFileResponse
    {
        $user = $request->user();
        if (! $access->canAccessDocument($user, $document)) {
            abort(404, 'Document not found or access is not permitted.');
        }

        $audit->record($document->organization_id, 'document.downloaded', 'document', $document->id, [
            'doc_number' => $document->doc_number,
            'revision' => $document->revision,
        ], $user->id, $request);

        return $vault->streamVerifiedDownload($document->stored_name, $document->original_name, $document->sha256);
    }

    public function reviewDownload(Request $request, Document $document, AccessControlService $access, VaultFileService $vault, AuditLogger $audit): BinaryFileResponse
    {
        $user = $request->user();
        if (! $access->canWorkflowInspectDocument($user, $document)) {
            abort(404);
        }

        if (
            ! in_array($document->approval_state, ['SUBMITTED', 'IN_REVIEW'], true)
            || (int) $document->review_user_id !== (int) $user->id
            || $document->scan_status !== 'CLEAN'
        ) {
            abort(404, 'Document is not assigned to your active clean review queue.');
        }

        $audit->record($document->organization_id, 'document.review_downloaded', 'document', $document->id, [], $user->id, $request);

        return $vault->streamVerifiedDownload($document->stored_name, $document->original_name, $document->sha256);
    }

    private function appendEvent(
        int $documentId,
        int $actorUserId,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $comments
    ): DocumentApprovalEvent {
        $prevHash = DocumentApprovalEvent::query()
            ->where('document_id', $documentId)
            ->orderByDesc('id')
            ->value('event_hash') ?? 'GENESIS';

        $timestamp = now()->utc()->format('Y-m-d H:i:s');
        $eventHash = DocumentApprovalEvent::computeHash(
            $documentId,
            $actorUserId,
            $action,
            $fromStatus,
            $toStatus,
            $comments,
            $timestamp,
            $prevHash
        );

        return DocumentApprovalEvent::query()->create([
            'document_id' => $documentId,
            'actor_user_id' => $actorUserId,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'comments' => $comments,
            'previous_hash' => $prevHash,
            'event_hash' => $eventHash,
            'created_at' => $timestamp,
        ]);
    }
}
