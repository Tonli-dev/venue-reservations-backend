<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Table;
use App\Models\Event;
use Illuminate\Http\Request;
use App\Http\Resources\ReservationResource;
use App\Http\Resources\EventResource;
use App\Http\Resources\TableResource;
use App\Http\Requests\Reservations\StoreReservationRequest;
use App\Http\Requests\Reservations\UpdateReservationRequest;
use App\Http\Resources\EventWithReservationsResource;

class ReservationController extends Controller
{
    public function index()
    {
        $reservations = Reservation::all();

        return ReservationResource::collection($reservations);
    }

    public function show(Reservation $reservation)
    {
        return new ReservationResource($reservation);
    }

    public function create()
    {
        $events = Event::where('date', '>', now())->get();
        $tables = Table::all();
        return [
            'data' => [
                'events' => EventWithReservationsResource::collection($events),
                'tables' => TableResource::collection($tables),
            ],
        ];
    }


    public function store(StoreReservationRequest $request)
    {
        $reservation = new Reservation();
        $reservation->table()->associate($request->table_id);
        $reservation->event()->associate($request->event_id);
        $reservation->reserved_by = $request->reserved_by;
        $reservation->is_temporary = $request->is_temporary ?? false;

        $reservation->save();

        return new ReservationResource($reservation);
    }

    public function storeGuest(Request $request, Event $event)
    {
        $validated = $request->validate([
            'table_id' => 'required|exists:tables,id',
            'reserved_by' => 'required|string|max:255',
            'is_temporary' => 'nullable|boolean',
        ]);

        $alreadyReserved = Reservation::where('event_id', $event->id)
            ->where('table_id', $validated['table_id'])
            ->exists();

        if ($alreadyReserved) {
            return response()->json([
                'message' => 'This table is already reserved for the selected event.',
            ], 422);
        }

        $reservation = new Reservation();
        $reservation->table()->associate($validated['table_id']);
        $reservation->event()->associate($event);
        $reservation->reserved_by = $validated['reserved_by'];
        $reservation->is_temporary = $validated['is_temporary'] ?? true;
        $reservation->save();

        return new ReservationResource($reservation);
    }

    public function edit(Reservation $reservation)
    {
    }

    public function update(UpdateReservationRequest $request, Reservation $reservation)
    {
        $reservation->table()->associate($request->table_id ?? $reservation->table_id);
        $reservation->event()->associate($request->event_id ?? $reservation->event_id);
        $reservation->reserved_by = $request->reserved_by ?? $reservation->reserved_by;
        $reservation->is_temporary = $request->is_temporary ?? $reservation->is_temporary;

        $reservation->save();

        return new ReservationResource($reservation);
    }
    public function destroy(Reservation $reservation)
    {
        $reservation->delete();
        return new ReservationResource($reservation);
    }

}
