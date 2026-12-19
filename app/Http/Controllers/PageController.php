<?php

namespace App\Http\Controllers;

use App\Models\CustomerPage;
use App\Models\PageItem;
use App\Models\User;
use App\Rules\ProfileVideo;
use App\Services\Region;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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

    public function uploadVideo(Request $request)
    {
        $page = $this->page($request);
        abort_if($page->cafe(), 403);
        $request->validate(['video' => ['bail', 'required', 'file', 'mimetypes:video/mp4,application/mp4', new ProfileVideo]],
            ['video.uploaded' => 'Upload failed. Choose an MP4 file no larger than 5 MB.', 'video.mimetypes' => 'Choose an MP4 video.']);
        $path = $request->file('video')->store('reels', 'local');
        abort_unless($path, 500);
        try {
            $this->replaceVideo($page, $path);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }

        return to_route('profile')->with('saved', 'Profile video saved.');
    }

    public function removeVideo(Request $request)
    {
        $page = $this->page($request);
        abort_if($page->cafe(), 403);
        $this->replaceVideo($page, null);

        return to_route('profile')->with('saved', 'Profile video removed.');
    }

    private function replaceVideo(CustomerPage $page, ?string $path): void
    {
        $old = DB::transaction(function () use ($page, $path) {
            $locked = CustomerPage::lockForUpdate()->findOrFail($page->id);
            $previous = $locked->profile_video;
            $locked->profile_video = $path;
            $locked->save();

            return $previous;
        });
        if ($old) {
            Storage::disk('local')->delete($old);
        }
    }

    public function video(Request $request, CustomerPage $page)
    {
        $owner = $request->user()?->isActive() && $request->user()->is($page->user);
        abort_unless(! $page->cafe() && $page->profile_video && ($owner || ($page->visible() && $page->template?->layout === 'kinetic')), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($page->profile_video), 404);

        return response()->file($disk->path($page->profile_video), [
            'Content-Type' => 'video/mp4', 'X-Content-Type-Options' => 'nosniff',
        ])->setPrivate()->setMaxAge(0)->setCache(['no_store' => true]);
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
            'currency' => [$page->cafe() ? 'sometimes' : 'exclude', 'required', Rule::in(array_keys(Region::SYMBOLS))],
            'price' => [$page->cafe() ? 'required' : 'exclude', 'numeric', 'between:0,999999.99', 'decimal:0,2'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ]);
        if ($page->cafe()) {
            $data['currency'] ??= $item->currency ?? app(Region::class)->currency;
        }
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

    public function show(string $username)
    {
        $user = User::where('username', strtolower($username))->firstOrFail();
        abort_unless($user->hasPublicUsername(), 404);

        $page = $user->pages()->where('category', $user->category)->firstOrFail();
        $page->setRelation('user', $user);

        return $this->publicPage($page, $username);
    }

    public function legacy(CustomerPage $page)
    {
        return $this->publicPage($page);
    }

    private function publicPage(CustomerPage $page, ?string $username = null)
    {
        abort_unless($page->visible(), 404);

        if ($page->user->hasPublicUsername() && $username !== $page->user->username) {
            return redirect()->to($page->publicUrl());
        }

        app(Region::class)->apply($page->user);

        return view('customer.public', compact('page'));
    }
}
