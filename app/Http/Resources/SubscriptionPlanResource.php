<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->only(['id', 'name', 'slug', 'description', 'price_minor', 'currency', 'billing_interval']) + [
            'item_limit' => $this->itemLimit(),
        ];
    }
}
