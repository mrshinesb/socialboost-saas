<?php

namespace App\Http\Controllers;

use App\Models\CustomerPage;
use App\Models\User;
use App\Services\Region;
use Illuminate\Http\Request;

class WikiPageController extends Controller
{
    public function manage(Request $request)
    {
        return $this->render($request->user()->currentPage(), editable: true);
    }

    public function show(Request $request, string $username)
    {
        $owner = User::where('username', strtolower($username))->firstOrFail();
        $viewer = $request->user();
        abort_if($owner->is($viewer) && $owner->category !== 'personal', 403);
        abort_unless($owner->hasPublicUsername() && $owner->category === 'personal' && $owner->isActive() && ! $owner->isAdmin(), 404);

        $editable = $owner->is($viewer) && ! $viewer->needsVerification();
        $page = $editable ? $owner->currentPage() : $owner->pages()->where('category', 'personal')->first();

        if (! $editable && ! $page?->wiki_published) {
            if ($viewer === null) {
                return redirect()->guest(route('login'));
            }
            if ($owner->is($viewer)) {
                return to_route('verification.notice');
            }

            abort(404);
        }

        if ($username !== $owner->username) {
            return redirect()->to($page->wikiUrl());
        }

        $previewing = $page->wiki_published && $request->query('view') === 'public';
        app(Region::class)->apply($owner, $page->public_language);

        return $this->render($page, $editable && ! $previewing);
    }

    private function render(CustomerPage $page, bool $editable)
    {
        $entries = $page->user->wikiEntries()->latest('updated_at')->latest('id')->simplePaginate(15)->withQueryString();

        return response()->view($editable ? 'customer.wiki' : 'customer.wiki-public', compact('page', 'entries', 'editable'))
            ->header('Cache-Control', 'private, no-store');
    }
}
