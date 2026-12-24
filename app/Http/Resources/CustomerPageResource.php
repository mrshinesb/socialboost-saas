<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

class CustomerPageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->only(['id', 'category', 'display_name', 'headline', 'bio', 'location', 'website', 'public_language']) + [
            'published' => (bool) $this->published,
            'template_id' => $this->page_template_id,
            'public_url' => $this->publicUrl(),
            'owner_preview_url' => $this->published
                ? URL::temporarySignedRoute('page.owner-preview', now()->addMinutes(15), ['page' => $this->public_id])
                : null,
            'qr_url' => route('api.v1.page.qr'),
            'video_url' => $this->profile_video ? route('api.v1.page.video.show') : null,
        ];
    }

    public function withResponse(Request $request, $response): void
    {
        $response->setStatusCode(200);
    }
}
