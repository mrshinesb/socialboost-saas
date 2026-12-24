<?php

namespace App\Http\Controllers;

use App\Models\CustomerPage;
use App\Models\PageTemplate;
use App\Models\PortfolioDesign as Design;
use App\Services\Region;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PortfolioDesignController extends Controller
{
    public function sample()
    {
        $preview = PageTemplate::where('layout', 'paper')->where('available', true)->when(request()->has('design'), fn ($query) => $query->whereKey(request()->integer('design')))->oldest('id')->firstOrFail();

        return app(TemplateController::class)->sample($preview);
    }

    private function page(Request $request, PageTemplate $template): ?CustomerPage
    {
        abort_unless($template->layout === 'paper' && $template->category === 'personal', 404);
        if ($request->routeIs('admin.*')) {
            return null;
        }
        $user = $request->user();
        abort_if($user->isAdmin(), 403);
        $owned = $template->orders()->where('user_id', $user->id)->where('status', 'approved')->exists();
        abort_unless($owned || (! $template->price_minor && $template->available), 403);

        return $user->currentPage();
    }

    public function edit(Request $request, PageTemplate $template)
    {
        $page = $this->page($request, $template);
        $api = $request->routeIs('api.v1.*');
        if ($api) {
            app(Region::class)->apply($page->user, $page->public_language);
        }
        $saved = Design::settingsFor($template, $page?->id);
        $settings = Design::resolve($template, $page, $saved);
        if ($api) {
            $photos = [];
            foreach (array_keys(array_filter($settings['photos'])) as $slot) {
                $photos[$slot] = route('api.v1.templates.paper.photo', [$template, $page->id, $slot]);
            }
            unset($settings['photos'], $saved['photos']);
            foreach (['fit', 'positions', 'content', 'headings', 'colors', 'cases'] as $field) {
                $settings[$field] = (object) $settings[$field];
                if (isset($saved[$field])) {
                    $saved[$field] = (object) $saved[$field];
                }
            }

            return response()->json([
                'settings' => $settings,
                'overrides' => (object) $saved,
                'photo_urls' => (object) $photos,
            ]);
        }
        $projects = $page ? $page->items->keyBy('id')->toArray() : Design::sampleProjects();

        return view('paper.edit', compact('template', 'page', 'settings', 'saved', 'projects'));
    }

    public function save(Request $request, PageTemplate $template)
    {
        $page = $this->page($request, $template);
        $rules = [
            'profile_qr' => 'sometimes|boolean',
            'intent' => 'sometimes|in:preview,save',
            'fit' => 'array:about,future,contact', 'fit.*' => 'in:cover,contain',
            'excluded' => 'array', 'excluded.*' => 'integer|min:0',
            'font' => 'sometimes|in:classic,modern,serif',
            'positions' => 'array:'.implode(',', Design::SECTIONS),
            'positions.*' => 'integer|min:1|max:99',
            'hidden' => 'array', 'hidden.*' => Rule::in(Design::SECTIONS),
            'headings' => 'array:'.implode(',', array_keys(Design::HEADINGS)),
            'headings.*' => 'nullable|string|max:80',
            'colors' => 'array:paper,ink,accent', 'colors.*' => ['regex:/^#[0-9a-fA-F]{6}$/'],
            'content' => 'array:'.implode(',', array_keys(Design::FIELDS)),
            'content.*' => 'nullable|string|max:2500',
            'content.email' => 'nullable|email|max:254',
            'content.website' => 'nullable|url:http,https|max:500',
            'content.social_url' => 'nullable|url:http,https|max:500',
            'cases' => 'array', 'cases.*' => 'array:title,company,role,goal,outcome',
            'cases.*.*' => 'nullable|string|max:1500',
            'remove' => 'array', 'remove.*' => Rule::in(Design::PHOTOS),
        ];
        foreach (Design::PHOTOS as $key) {
            $rules[$key] = 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=4096,max_height=4096';
        }
        $data = $request->validate($rules);
        $projects = $page ? $page->items()->pluck('id')->all() : array_keys(Design::sampleProjects());
        $settings = [
            'profile_qr' => $page && $request->boolean('profile_qr'),
            'excluded' => array_values(array_intersect($data['excluded'] ?? [], $projects)),
            'fit' => $data['fit'] ?? [],
            'positions' => $data['positions'] ?? [],
            'content' => array_filter($data['content'] ?? [], fn ($value) => filled($value)),
            'headings' => array_filter($data['headings'] ?? [], fn ($value) => filled($value)),
            'colors' => $data['colors'] ?? [], 'hidden' => array_values($data['hidden'] ?? []),
            'font' => $data['font'] ?? 'classic',
            'cases' => array_intersect_key($data['cases'] ?? [], array_flip($projects)),
        ];
        if (($data['intent'] ?? 'save') === 'preview') {
            $old = Design::settingsFor($template, $page?->id);
            $settings['photos'] = array_replace($old['photos'] ?? [], array_fill_keys($data['remove'] ?? [], null));
            $images = [];
            foreach (Design::PHOTOS as $slot) {
                if ($file = $request->file($slot)) {
                    $settings['photos'][$slot] = true;
                    $images[$slot] = 'data:'.$file->getMimeType().';base64,'.base64_encode($file->get());
                }
            }
            if ($page) {
                app(Region::class)->apply($page->user, $page->public_language);
            }

            return response()->view('customer.public', [
                'page' => $page ?? new CustomerPage(['category' => 'personal', 'display_name' => $template->name]),
                'preview' => $template, 'draft' => $settings, 'draftImages' => $images,
                'back' => $request->routeIs('api.v1.*') ? null : route($page ? 'templates.paper.edit' : 'admin.templates.paper.edit', $template),
            ])->header('Cache-Control', 'private, no-store');
        }

        $disk = Storage::disk('local');
        $uploads = [];
        try {
            foreach (Design::PHOTOS as $key) {
                if ($request->hasFile($key)) {
                    $uploads[$key] = $request->file($key)->store('paper', 'local');
                    abort_unless($uploads[$key], 500);
                }
            }
            $obsolete = DB::transaction(function () use ($settings, $template, $page, $data, $uploads) {
                PageTemplate::lockForUpdate()->findOrFail($template->id);
                $record = Design::firstOrNew(['page_template_id' => $template->id, 'customer_page_id' => $page?->id]);
                $old = $record->settings['photos'] ?? [];
                $settings['photos'] = array_replace($old, array_fill_keys($data['remove'] ?? [], null), $uploads);
                $record->settings = $settings;
                $record->save();

                return array_diff(array_filter($old), $settings['photos']);
            });
        } catch (\Throwable $e) {
            $disk->delete(array_values(array_filter($uploads)));
            throw $e;
        }
        $disk->delete(array_values($obsolete));

        if ($request->expectsJson() || $request->routeIs('api.v1.*')) {
            return response()->json(['message' => __('Portfolio design saved.')]);
        }

        return to_route($page ? 'templates.paper.edit' : 'admin.templates.paper.edit', $template)->with('saved', 'Portfolio design saved.');
    }

    public function photo(Request $request, PageTemplate $template, int $pageId, string $slot)
    {
        abort_unless($template->layout === 'paper' && in_array($slot, Design::PHOTOS, true), 404);
        if ($pageId) {
            $page = CustomerPage::findOrFail($pageId);
            $owner = $request->user()?->isActive() && $request->user()->is($page->user);
            if ($request->routeIs('api.v1.*')) {
                abort_unless($owner && $page->category === $request->user()->category, 404);
                abort_unless(PageTemplate::forCustomer($request->user())->whereKey($template->id)->exists(), 404);
            }
            $settings = Design::settingsFor($template, $pageId);
            $hidden = $settings['hidden'] ?? Design::settingsFor($template, null)['hidden'] ?? [];
            abort_unless($owner || ($page->visible() && $page->page_template_id === $template->id
                && ! ($slot === 'contact' && ($settings['profile_qr'] ?? false))
                && ! in_array($slot, $hidden, true)), 404);
        } else {
            abort_if($request->routeIs('api.v1.*'), 404);
            abort_unless($template->available || $request->user()?->can('settings.manage'), 404);
            $settings = Design::settingsFor($template, null);
        }
        $path = $settings['photos'][$slot] ?? null;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return response()->file($disk->path($path), ['X-Content-Type-Options' => 'nosniff'])->setPrivate()->setCache(['no_store' => true]);
    }
}
