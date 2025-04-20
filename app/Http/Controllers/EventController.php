<?php
namespace App\Http\Controllers;

use App\Http\Requests\Events\StoreEventRequest;
use App\Http\Requests\Events\UpdateEventRequest;
use App\Http\Resources\EventResource;
use App\Http\Resources\EventWithReservationsResource;
use App\Http\Resources\ReservationResource;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventController extends Controller
{

    public function index(Request $request)
    {

        $perPage       = $request->get('per_page') ? $request->get('per_page') : 50;
        $sortBy        = $request->get('sort_by') ? $request->get('sort_by') : 'date';
        $sortDirection = $request->get('sort_direction') ? $request->get('sort_direction') : 'asc';

        $showPastEvents = $request->show_past_events;

        if ($showPastEvents === 'true') {
            $events = Event::query();

        } else {
            $events = Event::where('date', '>=', now()->toDateString());
        }
        // filter
        if ($request->get('name')) {
            $events = $events->whereName($request->get('name'));
        }
        if ($request->get('date')) {
            $events = $events->whereDate('date', $request->get('date'));
        }
        // sort
        if ($sortBy == 'name') {
            $events = $events->orderByName($sortDirection);
        } else if ($sortBy == 'date') {
            $events = $events->orderByDate($sortDirection);
        }

        $events = $events->paginate($perPage);
        return EventResource::collection($events);
    }

    public function show(Event $event)
    {
        return new EventWithReservationsResource($event);
    }

    public function create()
    {
    }

    public function store(StoreEventRequest $request)
    {
        $event       = new Event();
        $event->name = $request->name;
        $event->date = $request->date;
        $event->save();

        return new EventResource($event);
    }

    public function edit(Event $event)
    {
    }

    public function update(UpdateEventRequest $request, Event $event)
    {
        $event->name            = $request->name ?? $event->name;
        $event->date            = $request->date ?? $event->date;
        $event->paypal_link     = isset($request->paypal_link) ? ($request->paypal_link ?? null) : $event->paypal_link;
        $event->paypal_link_vip = isset($request->paypal_link_vip) ? ($request->paypal_link_vip ?? null): $event->paypal_link_vip;
        $event->save();

        return new EventResource($event);
    }

    public function destroy(Event $event)
    {
        $event->delete();
        return new EventResource($event);
    }

    public function getUpcomingEvents()
    {
        $events = Event::where('date', '>', now())
            ->orderBy('date', 'asc')
            ->get();
        return EventResource::collection($events);
    }

    public function getReservations(Event $event)
    {
        return ReservationResource::collection($event->reservations);
    }
    
    public function updatePaypalLinks(Request $request, Event $event)
    {
        $event->paypal_link     = isset($request->paypal_link) ? $request->paypal_link : null;
        $event->paypal_link_vip = isset($request->paypal_link_vip) ? $request->paypal_link_vip : null;
        $event->save();

        return new EventResource($event);
    }

    public function uploadEventImage(Request $request, Event $event)
    {
        // Validate the incoming request
        $request->validate([
            'file' => 'required|image|max:5120', // 5MB max size
        ]);

        try {
            // Delete old image if exists
            if ($event->image_path) {
                $this->deleteEventImage($event);
            }

            // Process and store new image
            if ($request->hasFile('file')) {
                // Generate unique filename to prevent overwriting
                $fileName = time() . '_' . $request->file->getClientOriginalName();

                // Store the file
                Storage::disk('local')->put('public/event-images/' . $fileName, file_get_contents($request->file));

                // Update event record
                $event->image_path = $fileName;
                $event->save();

                return new EventWithReservationsResource($event);
            }

            return response()->json([
                'error' => "Problem sa slikom, molimo pokušajte opet.",
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => "Greška prilikom uploada slike: " . $e->getMessage(),
            ], 500);
        }
    }

    public function deleteEventImage(Event $event)
    {
        try {
            // Check if event has image
            if ($event->image_path) {
                // Delete file from storage
                $imagePath = 'public/event-images/' . $event->image_path;

                if (Storage::disk('local')->exists($imagePath)) {
                    Storage::disk('local')->delete($imagePath);
                }

                // Clear image path from database
                $event->image_path = null;
                $event->save();

                return new EventWithReservationsResource($event);
            }

            return response()->json([
                'message' => "Nema slike za brisanje.",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => "Greška prilikom brisanja slike: " . $e->getMessage(),
            ], 500);
        }
    }
}
