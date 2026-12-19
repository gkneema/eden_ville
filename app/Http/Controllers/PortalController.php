<?php

namespace App\Http\Controllers;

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

        return view('portal.index', [
            'title' => 'Client & Project Portal · '.config('efios.site_name'),
            'user' => $user,
            'projects' => $projects,
            'orgMemberships' => $orgMemberships,
            'activeOrg' => $activeOrg,
            'isOrgAdmin' => $isOrgAdmin,
        ]);
    }

    public function showProject(Request $request, Project $project, AccessControlService $access): View
    {
        $user = $request->user();

        if (! $access->canAccessProject($user, $project)) {
            abort(404, 'Project not found or access is not permitted.');
        }

        $project->load(['organization', 'client', 'memberships.user']);

        return view('portal.project', [
            'title' => $project->name.' · '.config('efios.site_name'),
            'user' => $user,
            'project' => $project,
        ]);
    }
}
