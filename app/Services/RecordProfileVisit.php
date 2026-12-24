<?php

namespace App\Services;

use App\Models\CustomerPage;
use App\Models\ProfileVisit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class RecordProfileVisit
{
    public function handle(Request $request, CustomerPage $page): void
    {
        $viewer = $request->user();
        if (! $request->isMethod('GET')
            || str_contains(strtolower($request->header('Sec-Purpose', '').' '.$request->header('Purpose', '')), 'prefetch')
            || $viewer?->id === $page->user_id
            || ($viewer && (! $viewer->isActive() || $viewer->isAdmin()))) {
            return;
        }

        $visitor = $viewer ? 'user:'.$viewer->id : 'session:'.hash('sha256', $request->session()->getId());
        $key = "profile-visit:$page->id:$visitor";
        $viewerId = $viewer?->share_profile_visits && ! $viewer->needsVerification() ? $viewer->id : null;
        $viewedAt = now();

        defer(function () use ($key, $viewerId, $page, $viewedAt) {
            if (! Cache::add($key, true, now()->addMinutes(30))) {
                return;
            }

            try {
                $data = ['customer_page_id' => $page->id, 'viewed_at' => $viewedAt];
                if ($viewerId === null) {
                    ProfileVisit::create($data);

                    return;
                }

                DB::transaction(function () use ($viewerId, $data) {
                    $viewer = User::lockForUpdate()->find($viewerId);
                    ProfileVisit::create($data + ['viewer_id' => $viewer?->share_profile_visits && $viewer->isActive() ? $viewerId : null]);
                });
            } catch (Throwable $error) {
                Cache::forget($key);
                throw $error;
            }
        });
    }
}
