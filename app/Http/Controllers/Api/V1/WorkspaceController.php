<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListRequest;
use App\Models\Workspace;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            $request->user()->activeWorkspaces()
                ->select('workspaces.id', 'workspaces.name', 'workspaces.slug', 'workspaces.status')
                ->orderBy('workspaces.id')
                ->get()
        );
    }

    public function show(Request $request, Workspace $workspace)
    {
        abort_unless(
            $request->user()->activeWorkspaces()
                ->whereKey($workspace->id)
                ->exists(),
            403
        );

        return response()->json($workspace->only(['id', 'name', 'slug', 'status']));
    }

    public function socialAccounts(ListRequest $request, int $workspace)
    {
        $workspace = $request->user()->activeWorkspaces()->findOrFail($workspace);

        return $workspace->socialAccounts()
            ->select(['id', 'social_platform_id', 'account_name', 'account_handle', 'status', 'connected_at'])
            ->with('platform:id,name,slug')
            ->latest('id')->paginate($request->pageSize())->withQueryString();
    }
}
