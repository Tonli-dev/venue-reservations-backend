<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\ReservationWithoutEventResource;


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
        'id' => $this->id,
        'name' => $this->name,
        'date' => $this->date,
        'paypal_link' => $this->paypal_link,
        'paypal_link_vip' => $this->paypal_link_vip,
        'reservations' => ReservationWithoutEventResource::collection($this->reservations),
        ];
    }
}
