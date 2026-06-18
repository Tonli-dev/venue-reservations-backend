<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Table;
use App\Models\Event;
use App\Models\SchemeItem;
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
        $reservations = Reservation::with(['table', 'schemeItem.zone', 'event'])->get();

        return ReservationResource::collection($reservations);
    }

    public function show(Reservation $reservation)
    {
        return new ReservationResource($reservation->load(['table', 'schemeItem.zone', 'event']));
    }

    public function create()
    {
        $events = Event::where('date', '>', now())->get();
        $tables = Table::all();
        $event = $requestEvent = request()->get('event_id') ? Event::find(request()->get('event_id')) : null;
        $schemeVersion = $event?->schemeVersion()->with(['zones', 'items.zone'])->first();

        return [
            'data' => [
                'events' => EventWithReservationsResource::collection($events),
                'tables' => TableResource::collection($tables),
                'zones' => $schemeVersion ? \App\Http\Resources\SchemeZoneResource::collection($schemeVersion->zones) : [],
                'scheme_items' => $schemeVersion ? \App\Http\Resources\SchemeItemResource::collection($schemeVersion->items) : [],
            ],
        ];
    }


    public function store(StoreReservationRequest $request)
    {
        $event = Event::findOrFail($request->event_id);
        $schemeItem = $this->resolveSchemeItemForEvent($event, $request->scheme_item_id, $request->table_id);

        $this->abortIfDuplicateReservation($event, $schemeItem);

        $reservation = new Reservation();
        $reservation->table()->associate($schemeItem?->legacy_table_id ?? $request->table_id);
        $reservation->schemeItem()->associate($schemeItem);
        $reservation->event()->associate($event);
        $reservation->reserved_by = $request->reserved_by;
        $reservation->is_temporary = $request->is_temporary ?? false;

        $reservation->save();

        return new ReservationResource($reservation->load(['table', 'schemeItem.zone', 'event']));
    }

    public function storeGuest(Request $request, Event $event)
    {
        $validated = $request->validate([
            'table_id' => 'nullable|exists:tables,id',
            'scheme_item_id' => 'required_without:table_id|exists:scheme_items,id',
            'reserved_by' => 'required|string|max:255',
            'is_temporary' => 'nullable|boolean',
        ]);

        $schemeItem = $this->resolveSchemeItemForEvent($event, $validated['scheme_item_id'] ?? null, $validated['table_id'] ?? null);
        $this->abortIfDuplicateReservation($event, $schemeItem);

        $reservation = new Reservation();
        $reservation->table()->associate($schemeItem?->legacy_table_id ?? ($validated['table_id'] ?? null));
        $reservation->schemeItem()->associate($schemeItem);
        $reservation->event()->associate($event);
        $reservation->reserved_by = $validated['reserved_by'];
        $reservation->is_temporary = $validated['is_temporary'] ?? true;
        $reservation->save();

        return new ReservationResource($reservation->load(['table', 'schemeItem.zone', 'event']));
    }

    public function edit(Reservation $reservation)
    {
    }

    public function update(UpdateReservationRequest $request, Reservation $reservation)
    {
        $event = Event::findOrFail($request->event_id ?? $reservation->event_id);
        $schemeItem = $this->resolveSchemeItemForEvent($event, $request->scheme_item_id, $request->table_id);

        $this->abortIfDuplicateReservation($event, $schemeItem, $reservation);

        $reservation->table()->associate($schemeItem?->legacy_table_id ?? $request->table_id ?? $reservation->table_id);
        $reservation->schemeItem()->associate($schemeItem ?? $reservation->schemeItem);
        $reservation->event()->associate($event);
        $reservation->reserved_by = $request->reserved_by ?? $reservation->reserved_by;
        $reservation->is_temporary = $request->is_temporary ?? $reservation->is_temporary;

        $reservation->save();

        return new ReservationResource($reservation->load(['table', 'schemeItem.zone', 'event']));
    }
    public function destroy(Reservation $reservation)
    {
        $reservation->delete();
        return new ReservationResource($reservation->load(['table', 'schemeItem.zone', 'event']));
    }

    private function resolveSchemeItemForEvent(Event $event, ?int $schemeItemId = null, ?int $tableId = null): ?SchemeItem
    {
        if (!$event->scheme_version_id) {
            return null;
        }

        $query = SchemeItem::query()
            ->where('scheme_version_id', $event->scheme_version_id)
            ->where('is_active', true)
            ->where('is_reservable', true)
            ->with('zone');

        $schemeItem = $schemeItemId
            ? (clone $query)->where('id', $schemeItemId)->first()
            : (clone $query)->where('legacy_table_id', $tableId)->first();

        if (!$schemeItem) {
            abort(422, 'The selected item does not belong to this event scheme or is not reservable.');
        }

        return $schemeItem;
    }

    private function abortIfDuplicateReservation(Event $event, ?SchemeItem $schemeItem, ?Reservation $currentReservation = null): void
    {
        $query = Reservation::where('event_id', $event->id);

        if ($schemeItem) {
            $query->where('scheme_item_id', $schemeItem->id);
        } else {
            return;
        }

        if ($currentReservation) {
            $query->where('id', '!=', $currentReservation->id);
        }

        if ($query->exists()) {
            abort(422, 'This item is already reserved for the selected event.');
        }
    }
}
