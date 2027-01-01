<?php

namespace App\Http\Controllers;

use App\Models\CustomerPage;
use App\Models\User;
use App\Services\Region;
use App\Support\VisitingCardArtwork;
use Illuminate\Http\Request;

class VisitingCardController extends Controller
{
    public function manage(Request $request)
    {
        return response()->view('customer.visiting-card-manage', [
            'page' => $this->ownerPage($request),
            'cardQrUrl' => route('visiting-card.preview-qr'),
        ])
            ->header('Cache-Control', 'private, no-store');
    }

    public function updateArtwork(Request $request)
    {
        $page = $this->ownerPage($request);
        $data = $request->validate([
            'visiting_card_artwork' => ['required', 'array:logo,front,back'],
            'visiting_card_artwork.*' => ['nullable', 'string', 'max:600000'],
        ]);

        $changes = $data['visiting_card_artwork'];
        $uploads = VisitingCardArtwork::normalize(array_filter($changes, fn ($value) => $value !== null));
        // Apply only edited slots so a web upload does not replace other images.
        $page->getConnection()->transaction(function () use ($page, $changes, $uploads) {
            $fresh = $page->newQuery()->lockForUpdate()->findOrFail($page->getKey());
            $artwork = $fresh->visiting_card_artwork ?? [];
            foreach ($changes as $slot => $value) {
                if ($value === null) {
                    unset($artwork[$slot]);
                } else {
                    $artwork[$slot] = $uploads[$slot];
                }
            }
            $fresh->update(['visiting_card_artwork' => $artwork]);
        });

        return to_route('visiting-card.manage')->with('saved', 'Visiting card photos saved.');
    }

    public function show(string $username)
    {
        $user = User::where('username', strtolower($username))->firstOrFail();
        abort_unless($user->hasPublicUsername(), 404);
        $page = $user->pages()->where('category', $user->category)->firstOrFail();
        $page->setRelation('user', $user);

        return $this->render($page, $username);
    }

    public function legacy(CustomerPage $page)
    {
        return $this->render($page);
    }

    private function render(CustomerPage $page, ?string $username = null)
    {
        abort_unless($page->visible(), 404);
        if ($page->user->hasPublicUsername() && $username !== $page->user->username) {
            return redirect()->to($page->visitingCardUrl());
        }

        app(Region::class)->apply($page->user, $page->public_language);

        return response()->view('customer.visiting-card', [
            'page' => $page,
            'cardQrUrl' => route('page.visiting-card-qr', ['page' => $page->public_id]),
        ])
            ->header('Cache-Control', 'private, no-store');
    }

    public function qr(Request $request)
    {
        $page = $this->ownerPage($request);
        abort_unless($page->visible(), 404);

        return $page->qrResponse($page->visitingCardUrl());
    }

    public function previewQr(Request $request)
    {
        $page = $this->ownerPage($request);

        return $page->qrResponse($page->visitingCardUrl());
    }

    public function publicQr(CustomerPage $page)
    {
        abort_unless($page->visible(), 404);

        return $page->qrResponse($page->visitingCardUrl());
    }

    private function ownerPage(Request $request): CustomerPage
    {
        abort_if($request->user()->isAdmin(), 403);

        return $request->user()->currentPage();
    }
}
