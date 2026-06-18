<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SchemeItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'scheme_version_id' => $this->scheme_version_id,
            'scheme_zone_id' => $this->scheme_zone_id,
            'zone_id' => $this->scheme_zone_id,
            'legacy_table_id' => $this->legacy_table_id,
            'stable_key' => $this->stable_key,
            'label' => $this->label,
            'type' => $this->type,
            'capacity' => $this->capacity,
            'is_reservable' => $this->is_reservable,
            'is_active' => $this->is_active,
            'geometry' => $this->geometry,
            'style' => $this->style,
            'zone' => $this->whenLoaded('zone', fn () => new SchemeZoneResource($this->zone)),
        ];
    }
}
