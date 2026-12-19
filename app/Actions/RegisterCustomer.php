<?php

namespace App\Actions;

use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegisterCustomer
{
    public function handle(array $data, ?array $identity = null): array
    {
        $result = DB::transaction(function () use ($data, $identity) {
            $plan = SubscriptionPlan::available()->lockForUpdate()->find($data['plan_id']);
            if (! $plan) {
                throw ValidationException::withMessages(['plan_id' => 'Choose an available plan.']);
            }
            if ($identity && User::where('social_provider', $identity['provider'])->where('social_id', $identity['id'])->exists()) {
                throw ValidationException::withMessages(['email' => 'This social account is already registered. Please sign in.']);
            }
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'] ?? 'member'.Str::lower(Str::random(10)),
                'email' => $data['email'],
                'password' => $identity ? Str::random(64) : $data['password'],
                'status' => 'active',
                'category' => $data['category'] ?? 'personal',
            ]);

            $user->verification_required = true;
            if ($identity) {
                $user->social_provider = $identity['provider'];
                $user->social_id = $identity['id'];
            }
            $user->save();

            $data['workspace_name'] ??= $data['name'];
            $base = Str::slug($data['workspace_name']) ?: 'workspace';
            $slug = $base.'-'.Str::lower(Str::random(6));

            $workspace = Workspace::create([
                'owner_id' => $user->id,
                'name' => $data['workspace_name'],
                'slug' => $slug,
                'status' => 'active',
            ]);

            $workspace->members()->attach($user->id, ['role' => 'owner', 'status' => 'active']);

            $chosen = $workspace->subscriptions()->make(['subscription_plan_id' => $plan->id]);
            if (filled($data['promo_code'] ?? null)) {
                $chosen->quotePromo($data['promo_code'], $plan, $user->id);
            }
            if (isset($data['quoted_minor']) && $plan->price_minor - (int) $chosen->discount_minor !== (int) $data['quoted_minor']) {
                throw ValidationException::withMessages(['promo_code' => 'The price changed. Check your code again.']);
            }
            if ($plan->price_minor > 0) {
                $workspace->startFreePlan();
                $chosen->status = 'pending';
            } else {
                $chosen->status = 'active';
                $chosen->starts_at = now();
            }
            $chosen->save();

            return [$user, $workspace];
        });

        event(new Registered($result[0]));

        return $result;
    }
}
