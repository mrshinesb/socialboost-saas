<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

class CustomerPageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $personal = $this->category === 'personal';

        return $this->only(['id', 'category', 'display_name', 'headline', 'bio', 'location', 'address', 'phone', 'brand_line', 'tagline', 'website', 'public_language']) + [
            'published' => (bool) $this->published,
            'template_id' => $this->page_template_id,
            'public_url' => $this->publicUrl(),
            'visiting_card_url' => $personal && $this->published ? $this->visitingCardUrl() : null,
            'visiting_card_artwork' => $personal && $this->visiting_card_artwork !== null
                ? (object) $this->visiting_card_artwork
                : null,
            'visiting_card_template' => $personal ? $this->personalTemplate('visiting-card') : null,
            'wiki_template' => $personal ? $this->personalTemplate('wiki') : null,
            'wiki_title' => $personal ? $this->wikiTitle() : null,
            'wiki_published' => $personal && (bool) $this->wiki_published,
            'wiki_url' => $personal && $this->user->hasPublicUsername()
                ? $this->wikiUrl()
                : null,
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
