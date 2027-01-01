<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Models\SocialPlatform;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SocialAccountController extends Controller
{
    private const PLATFORMS = [
        'facebook' => 'Facebook',
        'x' => 'X (Twitter)',
        'youtube' => 'YouTube',
        'tiktok' => 'TikTok',
    ];

    public function index(ListRequest $request, ?int $workspace = null)
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);
        $workspaces = $user->activeWorkspaces();
        $selected = $workspace === null
            ? (clone $workspaces)->orderBy('workspaces.id')->first()
            : (clone $workspaces)->findOrFail($workspace);
        $canEdit = $selected !== null && in_array($selected->pivot->role, ['owner', 'admin'], true);
        $accounts = $selected?->socialAccounts()
            ->select(['id', 'social_platform_id', 'account_name', 'account_handle', 'profile_url', 'status', 'connected_at'])
            ->with('platform:id,name,slug')->latest('id')->paginate($request->pageSize())->withQueryString();

        if ($request->routeIs('api.v1.*')) {
            return response()->json($accounts->toArray() + ['can_edit' => $canEdit]);
        }

        return view('customer.social-accounts', [
            'page' => $user->currentPage(),
            'workspaces' => $workspaces->orderBy('workspaces.id')->get(),
            'workspace' => $selected,
            'accounts' => $accounts,
            'canEdit' => $canEdit,
            'platforms' => self::PLATFORMS,
        ]);
    }

    public function store(Request $request, int $workspace)
    {
        $selected = $this->editableWorkspace($request, $workspace);
        $data = $this->validateProfile($request, ['platform' => ['required', Rule::in(array_keys(self::PLATFORMS))]]);
        $platform = SocialPlatform::firstOrCreate(
            ['slug' => $data['platform']],
            ['name' => self::PLATFORMS[$data['platform']], 'is_active' => true],
        );
        $account = $selected->socialAccounts()->create([
            'social_platform_id' => $platform->id,
            'external_account_id' => 'manual:'.Str::uuid(),
            'account_name' => $data['account_handle'],
            'account_handle' => $data['account_handle'],
            'profile_url' => $data['profile_url'],
            'status' => 'manual',
        ]);

        return $request->routeIs('api.v1.*')
            ? response()->json(['data' => $account->only(['id', 'account_handle', 'profile_url'])], 201)
            : to_route('social-accounts.index', $workspace)->with('saved', 'Social profile added.');
    }

    public function update(Request $request, int $workspace, int $account)
    {
        $selected = $this->editableWorkspace($request, $workspace);
        $profile = $selected->socialAccounts()->findOrFail($account);
        $data = $this->validateProfile($request);
        if ($profile->status === 'manual') {
            $data['account_name'] = $data['account_handle'];
        }
        $profile->update($data);

        return $request->routeIs('api.v1.*')
            ? response()->noContent()
            : to_route('social-accounts.index', $workspace)->with('saved', 'Social profile updated.');
    }

    private function editableWorkspace(Request $request, int $workspace): Workspace
    {
        abort_if($request->user()->isAdmin(), 403);

        return $request->user()->activeWorkspaces()->wherePivotIn('role', ['owner', 'admin'])->findOrFail($workspace);
    }

    private function validateProfile(Request $request, array $extra = []): array
    {
        return $request->validate([
            'account_handle' => ['required', 'string', 'max:100'],
            'profile_url' => ['required', 'url:http,https', 'max:500'],
        ] + $extra);
    }
}
