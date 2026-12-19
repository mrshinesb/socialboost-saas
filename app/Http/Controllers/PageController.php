<?php

namespace App\Http\Controllers;

use App\Models\CustomerPage;
use App\Models\PageItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PageController extends Controller
{
    private function page(Request $request): CustomerPage
    {
        abort_if($request->user()->isAdmin(), 403);

        return $request->user()->currentPage();
    }

    public function index(Request $request)
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $page = $this->page($request);
        $editing = $request->has('edit') ? $page->items()->findOrFail($request->integer('edit')) : null;

        return view('customer.dashboard', compact('page', 'editing'));
    }

    public function profile(Request $request)
    {
        return view('customer.profile', ['page' => $this->page($request)]);
    }

    public function update(Request $request)
    {
        $page = $this->page($request);
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:700'],
            'location' => ['nullable', 'string', 'max:150'],
            'website' => ['nullable', 'url:http,https', 'max:500'],
            'published' => ['boolean'],
        ]);
        $data['published'] = $request->boolean('published');
        $page->update($data);

        return to_route('dashboard')->with('saved', 'Profile saved.');
    }

    public function category(Request $request)
    {
        abort_if($request->user()->isAdmin(), 403);
        $data = $request->validate(['category' => ['required', 'in:personal,cafe']]);
        $request->user()->switchCategory($data['category']);

        return to_route('dashboard');
    }

    public function save(Request $request, ?int $id = null)
    {
        $page = $this->page($request);
        $item = $id === null ? $page->items()->make() : $page->items()->findOrFail($id);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:600'],
            'url' => [$page->cafe() ? 'exclude' : 'nullable', 'url:http,https', 'max:500'],
            'price' => [$page->cafe() ? 'required' : 'exclude', 'numeric', 'between:0,999999.99', 'decimal:0,2'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ]);
        unset($data['photo']);
        $old = $item->image;
        if ($request->hasFile('photo')) {
            $data['image'] = $request->file('photo')->store('pages', 'local');
            abort_unless($data['image'], 500);
        }
        try {
            DB::transaction(function () use ($item, $page, $request, $data) {
                if (! $item->exists) {
                    $workspace = $request->user()->ownedWorkspaces()->oldest('id')->lockForUpdate()->first();
                    $limit = $workspace?->currentSubscription?->plan?->itemLimit();
                    if ($limit !== null && $page->items()->count() >= $limit) {
                        throw ValidationException::withMessages([
                            'title' => 'Plan limit reached. Remove an item or choose a higher plan under Plans.',
                        ]);
                    }
                }
                $item->fill($data)->save();
            });
        } catch (\Throwable $error) {
            if (isset($data['image'])) {
                Storage::disk('local')->delete($data['image']);
            }
            throw $error;
        }
        if ($old && $old !== $item->image) {
            Storage::disk('local')->delete($old);
        }

        return to_route('dashboard')->with('saved', $page->cafe() ? 'Menu item saved.' : 'Project saved.');
    }

    public function remove(Request $request, int $id)
    {
        $item = $this->page($request)->items()->findOrFail($id);
        $item->delete();
        if ($item->image) {
            Storage::disk('local')->delete($item->image);
        }

        return to_route('dashboard')->with('saved', 'Item removed.');
    }

    public function photo(Request $request, PageItem $item)
    {
        $page = $item->page;
        abort_unless($item->image && ($page->visible() || ($request->user()?->isActive() && $request->user()->is($page->user))), 404);

        return Storage::disk('local')->response($item->image, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function qr(Request $request)
    {
        return view('customer.qr', ['page' => $this->page($request)]);
    }

    public function image(Request $request)
    {
        return $this->page($request)->qrResponse();
    }

    public function show(CustomerPage $page)
    {
        abort_unless($page->visible(), 404);

        return view('customer.public', compact('page'));
    }
}
