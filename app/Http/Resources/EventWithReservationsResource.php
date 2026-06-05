<?php
namespace App\Http\Resources;

use App\Http\Resources\ReservationWithoutEventResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventWithReservationsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'name'            => $this->name,
            'date'            => $this->date,
            'reservations'    => ReservationWithoutEventResource::collection($this->reservations),
            'image_url'       => $this->imageUrl,
        ];
    }
}
