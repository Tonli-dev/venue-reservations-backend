<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Reservation;
use App\Models\SchemeItem;
use App\Models\SchemeVersion;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DynamicEventSchemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_event_scheme_endpoint_returns_dynamic_scheme_data(): void
    {
        $event = Event::where('name', 'Acoustic Dinner Session')->firstOrFail();

        $response = $this->getJson("/api/events/{$event->id}/scheme");

        $response
            ->assertOk()
            ->assertJsonPath('data.event.name', 'Acoustic Dinner Session')
            ->assertJsonPath('data.scheme_version.name', 'Arena Concert')
            ->assertJsonCount(4, 'data.zones')
            ->assertJsonPath('data.items.0.scheme_version_id', $event->scheme_version_id);

        $this->assertGreaterThan(100, count($response->json('data.items')));
        $this->assertGreaterThan(0, count($response->json('data.elements')));
    }

    public function test_guest_reservation_rejects_item_from_another_event_scheme(): void
    {
        $event = Event::where('name', 'Rooftop Jazz Night')->firstOrFail();
        $badItem = SchemeItem::where('scheme_version_id', '!=', $event->scheme_version_id)->firstOrFail();

        $response = $this->postJson("/api/events/{$event->id}/reservations", [
            'scheme_item_id' => $badItem->id,
            'reserved_by' => 'Invalid Guest',
            'is_temporary' => true,
        ]);

        $response->assertStatus(422);
    }

    public function test_reservation_rejects_duplicate_event_scheme_item(): void
    {
        $event = Event::where('name', 'Acoustic Dinner Session')->firstOrFail();
        $item = SchemeItem::where('scheme_version_id', $event->scheme_version_id)
            ->whereDoesntHave('reservations', fn ($query) => $query->where('event_id', $event->id))
            ->firstOrFail();

        $payload = [
            'scheme_item_id' => $item->id,
            'reserved_by' => 'Duplicate Test',
            'is_temporary' => true,
        ];

        $this->postJson("/api/events/{$event->id}/reservations", $payload)->assertCreated();
        $this->postJson("/api/events/{$event->id}/reservations", $payload)->assertStatus(422);
    }

    public function test_event_creation_auto_selects_seasonal_default_scheme(): void
    {
        Sanctum::actingAs(User::firstOrFail());

        $venue = Venue::firstOrFail();

        $response = $this->postJson('/api/events', [
            'name' => 'July Patio Demo',
            'date' => '2026-07-10',
            'venue_id' => $venue->id,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.scheme_version.name', 'Summer Outdoor Terrace');
    }

    public function test_event_scheme_reassignment_is_rejected_when_reservations_exist(): void
    {
        Sanctum::actingAs(User::firstOrFail());

        $event = Event::where('name', 'Rooftop Jazz Night')->firstOrFail();
        $targetScheme = SchemeVersion::where('id', '!=', $event->scheme_version_id)->firstOrFail();

        $this->assertTrue(Reservation::where('event_id', $event->id)->exists());

        $response = $this->putJson("/api/events/{$event->id}", [
            'name' => $event->name,
            'date' => $event->date,
            'venue_id' => $event->venue_id,
            'scheme_version_id' => $targetScheme->id,
        ]);

        $response->assertStatus(422);
    }
}
