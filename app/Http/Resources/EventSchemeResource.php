<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventSchemeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $event = $this->resource['event'];
        $schemeVersion = $this->resource['scheme_version'];

        return [
            'event' => [
                'id' => $event->id,
                'name' => $event->name,
                'date' => $event->date,
                'venue_id' => $event->venue_id,
                'scheme_version_id' => $schemeVersion?->id,
                'image_url' => $event->imageUrl,
            ],
            'scheme_version' => $schemeVersion ? new SchemeVersionResource($schemeVersion) : null,
            'zones' => $schemeVersion ? SchemeZoneResource::collection($schemeVersion->zones) : [],
            'items' => $schemeVersion ? SchemeItemResource::collection($schemeVersion->items) : [],
            'elements' => $schemeVersion ? SchemeElementResource::collection($schemeVersion->elements) : [],
            'reservations' => ReservationWithoutEventResource::collection($event->reservations),
        ];
    }
}
