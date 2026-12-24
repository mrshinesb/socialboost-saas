<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PageItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->only(['id', 'title', 'description', 'url', 'currency']) + [
            'price_minor' => $this->price === null ? null : (int) round($this->price * 100),
            'photo_url' => $this->image ? route('api.v1.page.items.photo', $this->id) : null,
        ];
    }
}
