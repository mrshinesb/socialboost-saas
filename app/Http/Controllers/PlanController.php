<?php

namespace App\Http\Controllers;

use App\Http\Resources\CustomerSubscriptionResource;
use App\Models\AuditLog;
use App\Models\PromoCode;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlanController extends Controller
{
    public function subscription(Request $request)
    {
        $workspace = $this->workspace($request)->load(['currentSubscription.plan', 'pendingSubscription.plan']);

        return response()->json([
            'current' => $workspace->currentSubscription ? new CustomerSubscriptionResource($workspace->currentSubscription) : null,
            'pending' => $workspace->pendingSubscription ? new CustomerSubscriptionResource($workspace->pendingSubscription) : null,
            'gateways' => app(\App\Services\Payments\PaymentProcessor::class)->gateways(),
        ]);
    }

    private function workspace(Request $request): Workspace
    {
        abort_if($request->user()->isAdmin(), 403);
        $workspace = $request->user()->billingWorkspace();
        abort_unless($workspace && $workspace->status === 'active', 403);

        return $workspace;
    }

    public function compare(Request $request)
    {
        $workspace = $this->workspace($request);
        $page = $request->user()->currentPage();
        $plans = SubscriptionPlan::available()->get();

        $promo = null;
        $discounts = [];
        if ($id = $request->session()->get('promo_preview')) {
            $promo = PromoCode::find($id);
            if ($promo?->availableFor($workspace->owner_id)) {
                foreach ($plans as $plan) {
                    if ($plan->id !== $workspace->currentSubscription?->subscription_plan_id && $promo->discount($plan)) {
                        $discounts[$plan->id] = $promo->discount($plan);
                    }
                }
            }
        }

        return view('customer.plans', compact('workspace', 'page', 'plans', 'promo', 'discounts'));
    }

    public function previewPromo(Request $request)
    {
        $workspace = $this->workspace($request);
        $data = $request->validate(['promo_code' => ['required', 'string', 'max:40']]);
        $promo = PromoCode::where('code', strtoupper(trim($data['promo_code'])))->first();

        if ($request->routeIs('api.v1.*')) {
            $planId = $request->validate(['plan_id' => ['required', 'integer']])['plan_id'];
            $plan = SubscriptionPlan::available()->findOrFail($planId);
            if ($workspace->currentSubscription?->subscription_plan_id === $plan->id
                || ! $promo?->availableFor($workspace->owner_id)
                || ! ($discount = $promo->discount($plan))) {
                throw ValidationException::withMessages(['promo_code' => 'This code is unavailable for this account or plan.']);
            }

            return response()->json([
                'plan_id' => $plan->id,
                'original_price_minor' => $plan->price_minor,
                'discount_minor' => $discount,
                'total_minor' => $plan->price_minor - $discount,
                'currency' => $plan->currency,
            ]);
        }

        return to_route('plans')->with('promo_preview', $promo?->id ?? -1);
    }

    public function requestChange(Request $request, SubscriptionPlan $plan)
    {
        $workspace = $this->workspace($request);
        $data = $request->validate(['promo_code' => ['nullable', 'string', 'max:40'], 'quoted_minor' => ['nullable', 'integer', 'min:0']]);
        $change = DB::transaction(function () use ($workspace, $plan, $data) {
            $workspace = Workspace::lockForUpdate()->findOrFail($workspace->id);
            $plan = SubscriptionPlan::available()->lockForUpdate()->findOrFail($plan->id);
            if ($workspace->pendingSubscription || $workspace->currentSubscription?->subscription_plan_id == $plan->id) {
                throw ValidationException::withMessages(['plan' => 'Check your current and pending plans before requesting a change.']);
            }
            $change = $workspace->subscriptions()->make(['subscription_plan_id' => $plan->id, 'status' => 'pending']);
            if (! empty($data['promo_code'])) {
                $change->quotePromo($data['promo_code'], $plan, $workspace->owner_id);
            }
            if (isset($data['quoted_minor']) && $plan->price_minor - (int) $change->discount_minor !== (int) $data['quoted_minor']) {
                throw ValidationException::withMessages(['promo_code' => 'The price changed. Apply the code again to see the new total.']);
            }
            $change->save();

            return $change->setRelation('plan', $plan);
        });

        if ($request->routeIs('api.v1.*')) {
            return (new CustomerSubscriptionResource($change))->response()->setStatusCode(201);
        }

        return to_route('plans')->with('saved', 'Request sent for admin approval. Your current plan stays active until approval.');
    }

    public function withdraw(Request $request, int $subscription)
    {
        $updated = $this->workspace($request)->subscriptions()->whereKey($subscription)->where('status', 'pending')
            ->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        abort_unless($updated, 404);

        return $request->routeIs('api.v1.*')
            ? response()->noContent()
            : to_route('plans')->with('saved', 'Request withdrawn.');
    }

    public function index()
    {
        $plans = SubscriptionPlan::withCount(['subscriptions' => fn ($q) => $q->current()])->orderBy('price_minor')->get();
        $pending = Subscription::with(['promoCode', 'plan', 'workspace.currentSubscription.plan', 'workspace.owner'])->whereHas('workspace')->where('status', 'pending')->oldest('id')->paginate(15);

        return view('admin.plans.index', compact('plans', 'pending'));
    }

    public function form(?SubscriptionPlan $plan = null)
    {
        return view('admin.plans.form', ['plan' => $plan ?? new SubscriptionPlan(['is_active' => true, 'billing_interval' => 'month'])]);
    }

    public function save(Request $request, ?SubscriptionPlan $plan = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:400'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'between:0,999999.99'],
            'billing_interval' => ['required', 'in:month,year'],
            'items' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'is_active' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($plan, $data) {
            $plan = $plan ? SubscriptionPlan::lockForUpdate()->findOrFail($plan->id) : new SubscriptionPlan;
            $price = (int) round($data['price'] * 100);
            if ($plan->slug === 'free' && ($price !== 0 || ! $data['is_active'])) {
                throw ValidationException::withMessages(['price' => 'The default plan must stay free and available.']);
            }
            if ($plan->exists && $plan->subscriptions()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['plan' => 'Review outstanding requests for this plan before editing it.']);
            }
            $plan->slug ??= (Str::slug($data['name']) ?: 'plan').'-'.Str::lower(Str::random(8));
            $plan->fill([
                'name' => $data['name'], 'description' => $data['description'] ?? null, 'price_minor' => $price,
                'billing_interval' => $data['billing_interval'], 'is_active' => $data['is_active'],
                'features' => array_merge($plan->features ?? [], ['items' => isset($data['items']) ? (int) $data['items'] : null]),
            ])->save();
            AuditLog::create(['user_id' => auth()->id(), 'action' => 'plan.saved', 'subject_type' => SubscriptionPlan::class, 'subject_id' => $plan->id]);
        });

        return to_route('admin.plans.index')->with('saved', 'Plan saved.');
    }

    public function review(Request $request, Subscription $subscription)
    {
        $decision = $request->validate(['decision' => ['required', 'in:approve,decline']])['decision'];
        DB::transaction(function () use ($decision, $subscription) {
            $workspace = Workspace::lockForUpdate()->findOrFail($subscription->workspace_id);
            $pending = $workspace->subscriptions()->where('status', 'pending')->lockForUpdate()->findOrFail($subscription->id);
            if ($decision === 'approve') {
                $this->activate($workspace, $pending);
            } else {
                $pending->update(['status' => 'declined', 'cancelled_at' => now()]);
            }
            $this->record($pending, $decision);
        });

        return to_route('admin.plans.index')->with('saved', $decision === 'approve' ? 'Plan activated.' : 'Request declined.');
    }

    public function assign(Request $request, int $id)
    {
        $customer = User::customers()->findOrFail($id);
        $data = $request->validate(['plan_id' => ['required', 'integer'], 'promo_code' => ['nullable', 'string', 'max:40']]);
        $planId = $data['plan_id'];
        DB::transaction(function () use ($customer, $planId, $data) {
            $workspace = $customer->ownedWorkspaces()->oldest('id')->lockForUpdate()->firstOrFail();
            if ($workspace->pendingSubscription || $workspace->currentSubscription?->subscription_plan_id == $planId) {
                throw ValidationException::withMessages(['plan_id' => 'Review pending requests or select a different plan.']);
            }
            $subscription = $workspace->subscriptions()->make(['subscription_plan_id' => $planId]);
            if (! empty($data['promo_code'])) {
                $plan = SubscriptionPlan::available()->lockForUpdate()->findOrFail($planId);
                $subscription->quotePromo($data['promo_code'], $plan, $customer->id);
            }
            $this->activate($workspace, $subscription);
            $this->record($subscription, 'assign');
        });

        return to_route('admin.customers.show', $id)->with('saved', 'Plan assigned.');
    }

    private function activate(Workspace $workspace, Subscription $subscription): void
    {
        $plan = SubscriptionPlan::available()->lockForUpdate()->findOrFail($subscription->subscription_plan_id);
        if ($workspace->subscriptions()->current()->whereNotNull('provider_subscription_id')->exists()) {
            throw ValidationException::withMessages(['plan' => 'Manage this subscription through its billing provider.']);
        }
        $workspace->subscriptions()->current()->update(['status' => 'cancelled', 'ends_at' => now(), 'cancelled_at' => now()]);
        $subscription->fill(['status' => 'active', 'starts_at' => now()])->save();
        if ($subscription->promo_code_id) {
            $subscription->redeemPromo($plan, $workspace);
        }
    }

    private function record(Subscription $subscription, string $action): void
    {
        AuditLog::create(['user_id' => auth()->id(), 'workspace_id' => $subscription->workspace_id, 'action' => "subscription.$action",
            'subject_type' => Subscription::class, 'subject_id' => $subscription->id]);
    }
}
