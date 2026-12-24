<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Models\ProfileVisit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileVisitController extends Controller
{
    public function index(ListRequest $request)
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);

        $page = $user->currentPage();
        $visits = ProfileVisit::where('customer_page_id', $page->id)->where('viewed_at', '>=', ProfileVisit::cutoff());
        $counts = (clone $visits)->selectRaw('count(*) as total, count(viewer_id) as identified')->first();
        $summary = [
            'days' => ProfileVisit::RETENTION_DAYS,
            'total' => (int) $counts->total,
            'identified' => (int) $counts->identified,
            'anonymous' => (int) $counts->total - (int) $counts->identified,
        ];
        $visitors = $visits->whereNotNull('viewer_id')->with('viewer:id,name,username')
            ->orderByDesc('viewed_at')->orderByDesc('id')
            ->simplePaginate($request->pageSize())->withQueryString();

        if ($request->routeIs('api.v1.*')) {
            return response()->json([
                'summary' => $summary,
                'share_visits' => $user->share_profile_visits,
                'data' => $visitors->getCollection()->map(fn (ProfileVisit $visit) => [
                    'viewed_at' => $visit->viewed_at->toISOString(),
                    'name' => $visit->viewer?->name,
                    'username' => $visit->viewer?->username,
                ]),
                'has_more' => $visitors->hasMorePages(),
            ])->header('Cache-Control', 'private, no-store');
        }

        return response()->view('customer.profile-views', compact('page', 'summary', 'visitors', 'user'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function privacy(Request $request)
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);
        $request->validate(['share_visits' => ['required', 'boolean']]);
        $share = $request->boolean('share_visits');

        DB::transaction(function () use ($user, $share) {
            $account = User::lockForUpdate()->findOrFail($user->id);
            $account->share_profile_visits = $share;
            $account->save();
            if (! $share) {
                ProfileVisit::where('viewer_id', $account->id)->update(['viewer_id' => null]);
            }
        });

        return $request->routeIs('api.v1.*')
            ? response()->json(['share_visits' => $share])->header('Cache-Control', 'private, no-store')
            : to_route('profile.views')->with('saved', 'Visit privacy updated.');
    }
}
