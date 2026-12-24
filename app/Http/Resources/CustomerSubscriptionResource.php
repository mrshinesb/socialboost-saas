<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerSubscriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->only(['id', 'status', 'starts_at', 'ends_at', 'cancelled_at', 'trial_ends_at']) + [
            'plan' => new SubscriptionPlanResource($this->plan),
            'original_price_minor' => $this->original_price_minor,
            'discount_minor' => (int) $this->discount_minor,
        ];
    }
}
