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
                $file = $request->file('file');
                $fileName = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '-', $file->getClientOriginalName());

                // Store the file
                Storage::disk('local')->putFileAs('public/event-images', $file, $fileName);

                // Update event record
                $event->image_path = $fileName;
                $event->save();

                return new EventWithReservationsResource($event);
            }

            return response()->json([
                'error' => 'There was a problem with the image. Please try again.',
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Image upload failed: ' . $e->getMessage(),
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
                'message' => 'This event does not have an image to delete.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Image deletion failed: ' . $e->getMessage(),
            ], 500);
        }
    }
}
