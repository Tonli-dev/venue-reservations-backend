<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SchemeVersionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'scheme_template_id' => $this->scheme_template_id,
            'copied_from_version_id' => $this->copied_from_version_id,
            'version_number' => $this->version_number,
            'name' => $this->name,
            'status' => $this->status,
            'canvas_width' => $this->canvas_width,
            'canvas_height' => $this->canvas_height,
            'renderer_type' => $this->renderer_type,
            'published_at' => $this->published_at?->toISOString(),
            'template' => $this->whenLoaded('template', fn () => [
                'id' => $this->template->id,
                'venue_id' => $this->template->venue_id,
                'name' => $this->template->name,
                'slug' => $this->template->slug,
                'description' => $this->template->description,
            ]),
        ];
    }
}
