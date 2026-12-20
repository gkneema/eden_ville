<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Project;
use App\Services\AccessControlService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    public function index(Request $request, AccessControlService $access): View
    {
        $user = $request->user();
        $projects = $access->accessibleProjectsQuery($user)
            ->orderByDesc('id')
            ->get();

        $orgMemberships = $user->organizationMemberships()
            ->with('organization')
            ->where('is_active', true)
            ->get();

        $activeOrg = $access->resolveActiveOrganization($user, $request);
        $isOrgAdmin = $activeOrg !== null && $access->isOrganizationAdmin($user, $activeOrg->id);

        $accessibleDocuments = Document::query()
            ->with('project')
            ->whereNotIn('status', ['ARCHIVED', 'SUPERSEDED'])
            ->where('scan_status', 'CLEAN')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->filter(fn (Document $doc) => $access->canAccessDocument($user, $doc))
            ->values();

        $reviewQueue = Document::query()
            ->with(['project', 'uploader'])
            ->where('review_user_id', $user->id)
            ->where('scan_status', 'CLEAN')
            ->whereIn('approval_state', ['SUBMITTED', 'IN_REVIEW'])
            ->orderByDesc('updated_at')
            ->get()
            ->filter(fn (Document $doc) => $access->canWorkflowInspectDocument($user, $doc))
            ->values();

        return view('portal.index', [
            'title' => 'Client & Project Portal · '.config('efios.site_name'),
            'user' => $user,
            'projects' => $projects,
            'orgMemberships' => $orgMemberships,
            'activeOrg' => $activeOrg,
            'isOrgAdmin' => $isOrgAdmin,
            'accessibleDocuments' => $accessibleDocuments,
            'reviewQueue' => $reviewQueue,
        ]);
    }

    public function showProject(Request $request, Project $project, AccessControlService $access): View
    {
        $user = $request->user();

        if (! $access->canAccessProject($user, $project)) {
            abort(404, 'Project not found or access is not permitted.');
        }

        $project->load(['organization', 'client', 'memberships.user']);

        $projectDocuments = Document::query()
            ->with('project')
            ->where('project_id', $project->id)
            ->whereNotIn('status', ['ARCHIVED', 'SUPERSEDED'])
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Document $doc) => $access->canAccessDocument($user, $doc) || $access->canWorkflowInspectDocument($user, $doc))
            ->values();

        return view('portal.project', [
            'title' => $project->name.' · '.config('efios.site_name'),
            'user' => $user,
            'project' => $project,
            'projectDocuments' => $projectDocuments,
        ]);
    }
}
