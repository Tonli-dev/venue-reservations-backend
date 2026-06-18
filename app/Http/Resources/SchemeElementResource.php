<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SchemeElementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'scheme_version_id' => $this->scheme_version_id,
            'stable_key' => $this->stable_key,
            'type' => $this->type,
            'label' => $this->label,
            'geometry' => $this->geometry,
            'style' => $this->style,
            'sort_order' => $this->sort_order,
        ];
    }
}
