<?php

namespace App\Http\Controllers;

use App\Http\Resources\CustomerPageResource;
use App\Models\AuditLog;
use App\Models\CustomerPage;
use App\Models\PageItem;
use App\Models\PageTemplate;
use App\Models\PortfolioDesign;
use App\Models\TemplateOrder;
use App\Services\Region;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TemplateController extends Controller
{
    private function orderData(?TemplateOrder $order): ?array
    {
        return $order?->only(['id', 'page_template_id', 'status', 'price_minor', 'created_at']);
    }

    private function customer(Request $request)
    {
        abort_if($request->user()->isAdmin(), 403);

        return $request->user();
    }

    public function catalog(Request $request)
    {
        $user = $this->customer($request);
        $page = $user->currentPage();
        $templates = PageTemplate::forCustomer($user)->with(['orders' => fn ($q) => $q
            ->where('user_id', $user->id)->latest('id')->limit(1)])->orderBy('price_minor')->orderBy('id')->get();

        if ($request->routeIs('api.v1.*')) {
            return response()->json([
                'active_template_id' => $page->page_template_id,
                'gateways' => app(\App\Services\Payments\PaymentProcessor::class)->gateways(),
                'data' => $templates->map(function (PageTemplate $template) {
                    $order = $template->orders->first();
                    $unlocked = ! $template->price_minor || $order?->status === 'approved';

                    return $template->only(['id', 'name', 'category', 'palette', 'price_minor']) + [
                        'layout' => $template->package_id ? 'imported' : $template->layout,
                        'available' => (bool) $template->available,
                        'currency' => 'EUR',
                        'can_apply' => $unlocked,
                        'can_customize' => $unlocked && $template->layout === 'paper' && $template->category === 'personal',
                        'order' => $this->orderData($order),
                        'preview_url' => route('api.v1.templates.preview', $template),
                    ];
                }),
            ]);
        }

        return view('customer.templates', compact('templates', 'page'));
    }

    public function preview(Request $request, int $template)
    {
        $user = $this->customer($request);
        $preview = PageTemplate::forCustomer($user)->findOrFail($template);

        $api = $request->routeIs('api.v1.*');
        $canEditPaper = ! $api && $preview->layout === 'paper' && (! $preview->price_minor || $preview->orders()
            ->where('user_id', $user->id)->where('status', 'approved')->exists());
        $page = $user->currentPage();
        app(Region::class)->apply($user, $page->public_language);

        return response()->view('customer.public', ['page' => $page, 'preview' => $preview,
            'canEditPaper' => $canEditPaper, 'back' => $api ? null : route('templates.index')])->header('Cache-Control', 'private, no-store');
    }

    public function select(Request $request, int $template)
    {
        $user = $this->customer($request);
        $data = $request->validate(['action' => ['required', 'in:apply,request'], 'price_minor' => ['required', 'integer', 'min:0']]);
        $result = DB::transaction(function () use ($user, $template, $data) {
            $design = PageTemplate::forCustomer($user)->lockForUpdate()->findOrFail($template);
            $order = $design->orders()->where('user_id', $user->id)->whereIn('status', ['pending', 'approved'])->first();
            if ($data['action'] === 'request') {
                if ($order || ! $design->price_minor || $design->price_minor !== (int) $data['price_minor']) {
                    throw ValidationException::withMessages(['template' => 'The price or request status changed. Please check the catalog.']);
                }

                return $design->orders()->create(['user_id' => $user->id, 'price_minor' => $design->price_minor, 'status' => 'pending']);
            }
            abort_if($design->price_minor && $order?->status !== 'approved', 403);
            $page = $user->currentPage();
            $page->template()->associate($design);
            $page->save();

            return $page;
        });

        if ($request->routeIs('api.v1.*')) {
            return $result instanceof TemplateOrder
                ? response()->json(['data' => $this->orderData($result->refresh())], 201)
                : new CustomerPageResource($result);
        }

        $message = $result instanceof TemplateOrder
            ? 'Request submitted. You can apply the template after approval.'
            : 'Template applied. Your content and QR link are unchanged.';

        return to_route('templates.index')->with('saved', $message);
    }

    public function withdraw(Request $request, int $order)
    {
        $user = $this->customer($request);
        $updated = TemplateOrder::where('user_id', $user->id)->whereKey($order)->where('status', 'pending')
            ->update(['status' => 'withdrawn']);
        abort_unless($updated, 404);

        return $request->routeIs('api.v1.*')
            ? response()->noContent()
            : to_route('templates.index')->with('saved', 'Request withdrawn.');
    }

    public function admin()
    {
        $templates = PageTemplate::withExists(['pages', 'orders', 'customerDesigns'])->orderBy('category')->orderBy('price_minor')->orderBy('id')->get();
        $orders = TemplateOrder::with(['template', 'user'])->where('status', 'pending')->oldest('id')->paginate(15);

        return view('admin.templates.index', compact('templates', 'orders'));
    }

    public function form(?PageTemplate $template = null)
    {
        return view('admin.templates.form', ['template' => $template ?? new PageTemplate(['available' => true])]);
    }

    public function save(Request $request, ?PageTemplate $template = null)
    {
        $category = $template?->category ?? $request->validate(['category' => ['required', 'in:personal,cafe']])['category'];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('page_templates')->where('category', $category)->ignore($template?->id)],
            'layout' => $template?->package_id ? ['exclude'] : ['required', Rule::in(array_keys(PageTemplate::LAYOUTS)), Rule::when($category !== 'personal', 'not_in:kinetic,paper')],
            'palette' => $template?->package_id ? ['exclude'] : ['required', Rule::in(array_keys(PageTemplate::PALETTES))],
            'price' => ['required', 'numeric', 'decimal:0,2', 'between:0,999999.99'],
            'available' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($template, $category, $data) {
            $design = $template ? PageTemplate::lockForUpdate()->findOrFail($template->id) : new PageTemplate;
            $price = (int) round($data['price'] * 100);
            if ($design->is_default && ($price || ! $data['available'])) {
                throw ValidationException::withMessages(['price' => 'The default template must remain free and available.']);
            }
            if ($design->exists && $design->orders()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['price' => 'Review pending requests before editing this template.']);
            }
            unset($data['price']);
            $design->fill($data + ['category' => $category, 'price_minor' => $price])->save();
        });

        return to_route('admin.templates.index')->with('saved', 'Template saved.');
    }

    public function destroy(Request $request, int $template)
    {
        [$design, $photos] = DB::transaction(function () use ($request, $template) {
            $design = PageTemplate::lockForUpdate()->findOrFail($template);
            $design->loadExists(['pages', 'orders', 'customerDesigns']);
            if ($reason = $design->deletionBlocker()) {
                throw ValidationException::withMessages(['template' => $reason]);
            }

            $photos = PortfolioDesign::settingsFor($design, null)['photos'] ?? [];
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'template.deleted',
                'subject_type' => PageTemplate::class,
                'subject_id' => $design->id,
                'metadata' => $design->only('name', 'category', 'price_minor', 'layout'),
            ]);
            $design->forceDelete();

            return [$design, $photos];
        });

        $disk = Storage::disk('local');
        $clean = true;
        if ($design->package_id && Str::isUuid($design->package_id)) {
            $clean = $disk->deleteDirectory("templates/$design->package_id");
        }
        foreach (array_filter($photos) as $photo) {
            if (dirname($photo) === 'paper' && ! $disk->delete($photo)) {
                $clean = false;
            }
        }

        $redirect = to_route('admin.templates.index');

        return $clean ? $redirect->with('saved', "Deleted $design->name.")
            : $redirect->withErrors(['template' => 'Template deleted, but some files could not be removed.']);
    }

    public function review(Request $request, int $order)
    {
        $decision = $request->validate(['decision' => ['required', 'in:approved,declined']])['decision'];
        $updated = TemplateOrder::whereKey($order)->where('status', 'pending')->update([
            'status' => $decision, 'reviewed_by' => $request->user()->id,
        ]);
        abort_unless($updated, 404);

        return to_route('admin.templates.index')->with('saved', "Request $decision.");
    }

    public function kinetic()
    {
        $template = PageTemplate::where('category', 'personal')->where('layout', 'kinetic')->where('available', true)->oldest('id')->firstOrFail();

        return $this->sample($template);
    }

    public function sample(PageTemplate $template)
    {
        $cafe = $template->category === 'cafe';
        $page = new CustomerPage(['category' => $template->category, 'display_name' => $cafe ? 'Café Sol' : 'Luna Studio',
            'headline' => $cafe ? 'Daily · 8 am – 6 pm' : 'Independent design practice', 'location' => 'Madrid, Spain']);
        $items = $cafe ? [['Flat white', 'Double espresso and steamed milk.', 3.5], ['Lemon cake', 'Almond sponge with lemon glaze.', 4], ['Iced tea', 'Peach and fresh mint.', 3]]
            : [['Forma', 'Visual identity for a ceramics studio.'], ['North', 'Art direction for a travel journal.'], ['Field Notes', 'A collection of botanical prints.']];
        $page->setRelation('items', collect($items)->map(fn ($row) => new PageItem(['title' => $row[0], 'description' => $row[1], 'price' => $row[2] ?? null])));

        $back = request()->routeIs('admin.*') ? route('admin.templates.index') : (auth()->check() ? route('templates.index') : route('register'));

        return view('customer.public', ['page' => $page, 'preview' => $template, 'back' => $back]);
    }
}
