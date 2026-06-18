<?php
namespace App\Http\Controllers;

use App\Http\Requests\Events\StoreEventRequest;
use App\Http\Requests\Events\UpdateEventRequest;
use App\Http\Resources\EventSchemeResource;
use App\Http\Resources\EventResource;
use App\Http\Resources\EventWithReservationsResource;
use App\Http\Resources\ReservationResource;
use App\Models\Event;
use App\Models\SchemeVersion;
use App\Models\Venue;
use App\Services\SchemeVersionSelector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventController extends Controller
{
    public function __construct(private SchemeVersionSelector $schemeVersionSelector)
    {
    }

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

        $events = $events->with(['venue', 'schemeVersion.template'])->paginate($perPage);
        return EventResource::collection($events);
    }

    public function show(Event $event)
    {
        $event->load(['venue', 'schemeVersion.template', 'reservations.table', 'reservations.schemeItem.zone']);
        return new EventWithReservationsResource($event);
    }

    public function create()
    {
    }

    public function store(StoreEventRequest $request)
    {
        $venue = $this->resolveVenue($request->venue_id);
        $schemeVersion = $this->resolveSchemeVersion($venue, $request->date, $request->scheme_version_id);

        $event                    = new Event();
        $event->venue_id          = $venue?->id;
        $event->scheme_version_id = $schemeVersion?->id;
        $event->name              = $request->name;
        $event->date              = $request->date;
        $event->save();

        return new EventResource($event->load(['venue', 'schemeVersion.template']));
    }

    public function edit(Event $event)
    {
    }

    public function update(UpdateEventRequest $request, Event $event)
    {
        $venue = $this->resolveVenue($request->venue_id ?? $event->venue_id);
        $schemeVersion = $request->has('scheme_version_id')
            ? $this->resolveSchemeVersion($venue, $request->date ?? $event->date, $request->scheme_version_id)
            : $event->schemeVersion;

        if ($schemeVersion && $event->scheme_version_id && $schemeVersion->id !== $event->scheme_version_id && $event->reservations()->exists()) {
            return response()->json([
                'message' => 'Events with existing reservations cannot be reassigned to a different scheme version.',
            ], 422);
        }

        if (!$schemeVersion && !$event->scheme_version_id) {
            $schemeVersion = $this->resolveSchemeVersion($venue, $request->date ?? $event->date);
        }

        $event->venue_id          = $venue?->id ?? $event->venue_id;
        $event->scheme_version_id = $schemeVersion?->id ?? $event->scheme_version_id;
        $event->name              = $request->name ?? $event->name;
        $event->date              = $request->date ?? $event->date;
        $event->save();

        return new EventResource($event->load(['venue', 'schemeVersion.template']));
    }

    public function destroy(Event $event)
    {
        $event->delete();
        return new EventResource($event);
    }

    public function getUpcomingEvents()
    {
        $events = Event::where('date', '>', now())
            ->with(['venue', 'schemeVersion.template'])
            ->orderBy('date', 'asc')
            ->get();
        return EventResource::collection($events);
    }

    public function getReservations(Event $event)
    {
        return ReservationResource::collection($event->reservations()->with(['table', 'schemeItem.zone'])->get());
    }

    public function getScheme(Event $event)
    {
        $event->load(['venue', 'reservations.table', 'reservations.schemeItem.zone']);
        $schemeVersion = $event->schemeVersion()
            ->with(['template', 'zones', 'items.zone', 'elements'])
            ->first();

        return new EventSchemeResource([
            'event' => $event,
            'scheme_version' => $schemeVersion,
        ]);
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

    private function resolveVenue(?int $venueId): ?Venue
    {
        if ($venueId) {
            return Venue::findOrFail($venueId);
        }

        return Venue::query()->orderBy('id')->first();
    }

    private function resolveSchemeVersion(?Venue $venue, string $date, ?int $schemeVersionId = null): ?SchemeVersion
    {
        if (!$venue) {
            return null;
        }

        if ($schemeVersionId) {
            return SchemeVersion::query()
                ->where('id', $schemeVersionId)
                ->whereHas('template', fn ($query) => $query->where('venue_id', $venue->id))
                ->firstOrFail();
        }

        return $this->schemeVersionSelector->defaultForVenueAndDate($venue, $date);
    }
}
