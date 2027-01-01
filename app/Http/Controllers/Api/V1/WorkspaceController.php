<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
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

}
