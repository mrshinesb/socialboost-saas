<?php

namespace App\Http\Controllers;

use App\Models\CustomerPage;
use App\Models\User;
use App\Services\Region;
use Illuminate\Http\Request;

class VisitingCardController extends Controller
{
    public function manage(Request $request)
    {
        return response()->view('customer.visiting-card-manage', [
            'page' => $request->user()->currentPage(),
            'cardQrUrl' => route('visiting-card.preview-qr'),
        ])
            ->header('Cache-Control', 'private, no-store');
    }

    public function show(string $username)
    {
        $user = User::where('username', strtolower($username))->firstOrFail();
        abort_unless($user->hasPublicUsername(), 404);
        $page = $user->pages()->where('category', 'personal')->firstOrFail();
        $page->setRelation('user', $user);

        return $this->render($page, $username);
    }

    public function legacy(CustomerPage $page)
    {
        return $this->render($page);
    }

    private function render(CustomerPage $page, ?string $username = null)
    {
        $this->requirePublishedPersonalPage($page);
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
        $page = $request->user()->currentPage();
        $this->requirePublishedPersonalPage($page);

        return $page->qrResponse($page->visitingCardUrl());
    }

    public function previewQr(Request $request)
    {
        $page = $request->user()->currentPage();
        abort_unless($page->category === 'personal', 404);

        return $page->qrResponse($page->visitingCardUrl());
    }

    public function publicQr(CustomerPage $page)
    {
        $this->requirePublishedPersonalPage($page);

        return $page->qrResponse($page->visitingCardUrl());
    }

    private function requirePublishedPersonalPage(CustomerPage $page): void
    {
        abort_unless($page->category === 'personal' && $page->visible(), 404);
    }
}
