<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Resources\CustomerPageResource;
use App\Http\Resources\PageItemResource;
use App\Models\CustomerPage;
use App\Support\VisitingCardArtwork;
use App\Models\PageItem;
use App\Models\User;
use App\Services\ProfileVideo;
use App\Services\RecordProfileVisit;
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
        $page = $this->page($request);

        return $request->routeIs('api.v1.*')
            ? new CustomerPageResource($page)
            : view('customer.profile', compact('page'));
    }

    public function items(ListRequest $request)
    {
        return PageItemResource::collection($this->page($request)->items()->paginate($request->pageSize())->withQueryString());
    }

    public function item(Request $request, int $id)
    {
        return new PageItemResource($this->page($request)->items()->findOrFail($id));
    }

    public function itemPhoto(Request $request, int $id)
    {
        $page = $this->page($request);
        $item = $page->items()->findOrFail($id);
        $item->setRelation('page', $page);

        return $this->photo($request, $item);
    }

    public function profileVideo(Request $request)
    {
        return $this->video($request, $this->page($request));
    }

    public function update(Request $request)
    {
        $page = $this->page($request);
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:120'],
            'headline' => ['required', 'string', 'max:120'],
            'bio' => ['required', 'string', 'max:700'],
            'location' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'brand_line' => ['nullable', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:500'],
            'public_language' => ['nullable', Rule::in(array_keys(Region::LANGUAGES))],
            'published' => ['boolean'],
            'visiting_card_artwork' => [$page->cafe() ? 'prohibited' : 'sometimes', 'array:logo,front,back'],
            'visiting_card_artwork.*' => ['required', 'string', 'max:600000'],
        ]);
        if (array_key_exists('visiting_card_artwork', $data) && ! $page->cafe()) {
            $data['visiting_card_artwork'] = VisitingCardArtwork::normalize($data['visiting_card_artwork']);
        } else {
            unset($data['visiting_card_artwork']);
        }
        $data['published'] = $request->boolean('published');
        $page->update($data);

        if ($request->routeIs('api.v1.*')) {
            return new CustomerPageResource($page->refresh());
        }

        return to_route('dashboard')->with('saved', 'Profile saved.');
    }

    public function uploadVideo(Request $request, ProfileVideo $video)
    {
        $page = $this->page($request);
        $request->validate(['video' => ['bail', 'required', 'file']],
            ['video.uploaded' => __('Choose a playable video or GIF up to 5 seconds and 5 MB.')]);
        $path = $video->store($request->file('video'));
        try {
            $this->replaceVideo($page, $path);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }

        return $request->routeIs('api.v1.*')
            ? new CustomerPageResource($page->refresh())
            : to_route('profile')->with('saved', 'Profile video saved.');
    }

    public function removeVideo(Request $request)
    {
        $page = $this->page($request);
        $this->replaceVideo($page, null);

        return $request->routeIs('api.v1.*')
            ? response()->noContent()
            : to_route('profile')->with('saved', 'Profile video removed.');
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
        abort_unless($page->profile_video && ($owner || ($page->visible() && $page->template?->layout === 'kinetic')), 404);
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

        if ($request->routeIs('api.v1.*')) {
            return new CustomerPageResource($this->page($request));
        }

        return to_route('dashboard');
    }

    public function save(Request $request, ?int $id = null)
    {
        $page = $this->page($request);
        if ($id !== null) {
            $page->items()->findOrFail($id, ['id']);
        }
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:600'],
            'url' => [$page->cafe() ? 'exclude' : 'nullable', 'url:http,https', 'max:500'],
            'currency' => [$page->cafe() ? 'sometimes' : 'exclude', 'required', Rule::in(array_keys(Region::SYMBOLS))],
            'price' => [$page->cafe() ? 'required' : 'exclude', 'numeric', 'between:0,999999.99', 'decimal:0,2'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ]);
        unset($data['photo']);
        if ($request->hasFile('photo')) {
            $data['image'] = $request->file('photo')->store('pages', 'local');
            abort_unless($data['image'], 500);
        }
        try {
            [$item, $old] = DB::transaction(function () use ($id, $page, $request, $data) {
                if ($id === null) {
                    $workspace = $request->user()->ownedWorkspaces()->oldest('id')->lockForUpdate()->first();
                    $limit = $workspace?->currentSubscription?->plan?->itemLimit();
                    if ($limit !== null && $page->items()->count() >= $limit) {
                        throw ValidationException::withMessages([
                            'title' => 'Plan limit reached. Remove an item or choose a higher plan under Plans.',
                        ]);
                    }
                }
                $item = $id === null ? $page->items()->make() : $page->items()->lockForUpdate()->findOrFail($id);
                $old = $item->image;
                if ($page->cafe()) {
                    $data['currency'] ??= $item->currency ?? $request->user()->shop_currency ?? app(Region::class)->defaults->currency;
                }
                $item->fill($data)->save();

                return [$item, $old];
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

        if ($request->routeIs('api.v1.*')) {
            return (new PageItemResource($item->refresh()))->response()->setStatusCode($id === null ? 201 : 200);
        }

        return to_route('dashboard')->with('saved', $page->cafe() ? 'Menu item saved.' : 'Project saved.');
    }

    public function remove(Request $request, int $id)
    {
        $page = $this->page($request);
        $item = DB::transaction(function () use ($page, $id) {
            $item = $page->items()->lockForUpdate()->findOrFail($id);
            $item->delete();

            return $item;
        });
        if ($item->image) {
            Storage::disk('local')->delete($item->image);
        }

        return $request->routeIs('api.v1.*')
            ? response()->noContent()
            : to_route('dashboard')->with('saved', 'Item removed.');
    }

    public function photo(Request $request, PageItem $item)
    {
        $page = $item->page;
        abort_unless($item->image && ($page->visible() || ($request->user()?->isActive() && $request->user()->is($page->user))), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($item->image), 404);

        return $disk->response($item->image, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function qr(Request $request)
    {
        return view('customer.qr', ['page' => $this->page($request)]);
    }

    public function image(Request $request)
    {
        return $this->page($request)->qrResponse();
    }

    public function show(Request $request, string $username)
    {
        $user = User::where('username', strtolower($username))->firstOrFail();
        abort_unless($user->hasPublicUsername(), 404);

        $page = $user->pages()->where('category', $user->category)->firstOrFail();
        $page->setRelation('user', $user);

        return $this->publicPage($request, $page, $username);
    }

    public function legacy(Request $request, CustomerPage $page)
    {
        return $this->publicPage($request, $page);
    }

    public function ownerPreview(CustomerPage $page)
    {
        abort_unless($page->visible(), 404);
        app(Region::class)->apply($page->user, $page->public_language);

        return response()->view('customer.public', compact('page'))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    private function publicPage(Request $request, CustomerPage $page, ?string $username = null)
    {
        abort_unless($page->visible(), 404);

        if ($page->user->hasPublicUsername() && $username !== $page->user->username) {
            return redirect()->to($page->publicUrl());
        }

        app(Region::class)->apply($page->user, $page->public_language);
        app(RecordProfileVisit::class)->handle($request, $page);

        return view('customer.public', compact('page'));
    }
}
