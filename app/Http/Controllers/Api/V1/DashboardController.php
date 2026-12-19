<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $workspaceId = $request->integer('workspace_id');

        $workspace = $request->user()->workspaces()
            ->wherePivot('status', 'active')
            ->whereKey($workspaceId)
            ->first();

        abort_unless($workspace, 403, 'You do not have access to this workspace.');

        return response()->json([
            'workspace' => ['id' => $workspace->id, 'name' => $workspace->name],
            'connected_accounts' => $workspace->socialAccounts()->where('status', 'connected')->count(),
            'total_posts' => $workspace->posts()->count(),
            'scheduled_posts' => $workspace->posts()->whereHas('schedule', fn ($q) => $q->where('status', 'scheduled'))->count(),
            'subscription' => $workspace->subscriptions()->with('plan')->latest()->first(),
        ]);
    }
}
