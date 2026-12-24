<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['workspace_id' => ['sometimes', 'integer', 'min:1']]);
        $workspace = $request->user()->activeWorkspaces()
            ->when(isset($data['workspace_id']), fn ($query) => $query->whereKey($data['workspace_id']))
            ->withCount([
                'socialAccounts as connected_accounts' => fn ($query) => $query->where('status', 'connected'),
                'posts as total_posts',
                'posts as scheduled_posts' => fn ($query) => $query->whereHas('schedule', fn ($schedule) => $schedule->where('status', 'scheduled')),
            ])
            ->orderBy('workspaces.id')->first();

        abort_unless($workspace, 403, 'You do not have access to this workspace.');

        return response()->json([
            'workspace' => ['id' => $workspace->id, 'name' => $workspace->name],
            'connected_accounts' => $workspace->connected_accounts,
            'total_posts' => $workspace->total_posts,
            'scheduled_posts' => $workspace->scheduled_posts,
            'subscription' => $workspace->currentSubscription()->with('plan')->first(),
        ]);
    }
}
