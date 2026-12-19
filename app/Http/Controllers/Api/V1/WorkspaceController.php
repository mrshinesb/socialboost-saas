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
            $request->user()->workspaces()
                ->wherePivot('status', 'active')
                ->select('workspaces.id','workspaces.name','workspaces.slug','workspaces.status')
                ->get()
        );
    }

    public function show(Request $request, Workspace $workspace)
    {
        abort_unless(
            $request->user()->workspaces()
                ->whereKey($workspace->id)
                ->wherePivot('status', 'active')
                ->exists(),
            403
        );

        return response()->json($workspace->only(['id','name','slug','status']));
    }
}
