<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Organization;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\SchemeElement;
use App\Models\SchemeItem;
use App\Models\SchemeTemplate;
use App\Models\SchemeVersion;
use App\Models\SchemeZone;
use App\Models\Table;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueSchemeRule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::updateOrCreate(
            ['name' => 'Admin'],
            ['description' => 'Can manage demo events, reservations, schemes, and users.'],
        );

        User::updateOrCreate(
            ['email' => 'admin@venuereserve.test'],
            [
                'name' => 'Demo Admin',
                'last_name' => 'User',
                'username' => 'demo-admin',
                'password' => Hash::make('VenueReserve123!'),
                'role_id' => $adminRole->id,
                'email_verified_at' => now(),
            ],
        );

        $this->clearDemoData();

        $organization = Organization::create([
            'name' => 'VenueReserve Demo',
            'slug' => 'venuereserve-demo',
        ]);

        $venue = Venue::create([
            'organization_id' => $organization->id,
            'name' => 'VenueReserve Hall',
            'slug' => 'venuereserve-hall',
            'timezone' => 'Europe/Sarajevo',
        ]);

        $legacyTables = $this->seedLegacyTables();

        $indoor = $this->createSchemeVersion(
            $venue,
            'Indoor Multi-Zone Hall',
            'indoor-multi-zone-hall',
            'Indoor winter layout with main floor, gallery sections, VIP balcony, stage, bars, and service areas.',
            $this->indoorZones(),
            $this->indoorItems(),
            $this->indoorElements(),
            $legacyTables,
        );

        $outdoor = $this->createSchemeVersion(
            $venue,
            'Summer Outdoor Terrace',
            'summer-outdoor-terrace',
            'Outdoor summer layout with garden tables, patio rows, canopy tables, deck seating, and VIP cabanas.',
            $this->outdoorZones(),
            $this->outdoorItems(),
            $this->outdoorElements(),
            $legacyTables,
        );

        $arena = $this->createSchemeVersion(
            $venue,
            'Arena Concert',
            'arena-concert',
            'Arena layout with floor tables, lower bowl, upper tier, side pits, and VIP packages.',
            $this->arenaZones(),
            $this->arenaItems(),
            $this->arenaElements(),
            $legacyTables,
        );

        VenueSchemeRule::create([
            'venue_id' => $venue->id,
            'scheme_version_id' => $outdoor->id,
            'name' => 'Summer outdoor default',
            'start_month' => 6,
            'start_day' => 1,
            'end_month' => 8,
            'end_day' => 31,
            'priority' => 100,
        ]);

        VenueSchemeRule::create([
            'venue_id' => $venue->id,
            'scheme_version_id' => $indoor->id,
            'name' => 'Indoor season default',
            'start_month' => 9,
            'start_day' => 1,
            'end_month' => 5,
            'end_day' => 31,
            'priority' => 50,
        ]);

        $events = collect([
            Event::create([
                'venue_id' => $venue->id,
                'scheme_version_id' => $indoor->id,
                'name' => 'Rooftop Jazz Night',
                'date' => now()->addDays(7)->toDateString(),
            ]),
            Event::create([
                'venue_id' => $venue->id,
                'scheme_version_id' => $outdoor->id,
                'name' => 'Summer Tasting Social',
                'date' => now()->addDays(14)->toDateString(),
            ]),
            Event::create([
                'venue_id' => $venue->id,
                'scheme_version_id' => $arena->id,
                'name' => 'Acoustic Dinner Session',
                'date' => now()->addDays(23)->toDateString(),
            ]),
        ]);

        $this->seedReservations($events, $legacyTables);
    }

    private function clearDemoData(): void
    {
        Reservation::query()->delete();
        Event::withTrashed()->get()->each->forceDelete();
        SchemeElement::query()->delete();
        SchemeItem::query()->delete();
        SchemeZone::query()->delete();
        VenueSchemeRule::query()->delete();
        SchemeVersion::query()->delete();
        SchemeTemplate::query()->delete();
        Venue::query()->delete();
        Organization::query()->delete();
        Table::query()->delete();
    }

    private function seedLegacyTables(): Collection
    {
        $tables = collect();

        for ($i = 1; $i <= 96; $i++) {
            $table = Table::create(['label' => (string) $i, 'zone' => 'Red zone', 'x' => 0, 'y' => 0]);
            $tables->put($this->legacyKey('Red zone', (string) $i), $table);
        }

        for ($i = 1; $i <= 10; $i++) {
            $table = Table::create(['label' => (string) $i, 'zone' => 'Vip zone', 'x' => 0, 'y' => 0]);
            $tables->put($this->legacyKey('Vip zone', (string) $i), $table);
        }

        return $tables;
    }

    private function createSchemeVersion(
        Venue $venue,
        string $name,
        string $slug,
        string $description,
        array $zones,
        array $items,
        array $elements,
        Collection $legacyTables,
    ): SchemeVersion {
        $template = SchemeTemplate::create([
            'venue_id' => $venue->id,
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
        ]);

        $version = SchemeVersion::create([
            'scheme_template_id' => $template->id,
            'version_number' => 1,
            'name' => $name,
            'status' => 'published',
            'canvas_width' => 1200,
            'canvas_height' => 800,
            'renderer_type' => 'svg',
            'published_at' => now(),
        ]);

        $zoneModels = collect();
        foreach ($zones as $index => $zone) {
            $zoneModels->put($zone['key'], SchemeZone::create([
                'scheme_version_id' => $version->id,
                'name' => $zone['name'],
                'color' => $zone['color'],
                'sort_order' => $index + 1,
                'description' => $zone['description'] ?? null,
            ]));
        }

        foreach ($items as $item) {
            $legacyTable = $legacyTables->get($this->legacyKey($item['legacy_zone'], $item['label']));
            SchemeItem::create([
                'scheme_version_id' => $version->id,
                'scheme_zone_id' => $zoneModels->get($item['zone'])->id,
                'legacy_table_id' => $legacyTable?->id,
                'stable_key' => $item['stable_key'],
                'label' => $item['label'],
                'type' => $item['type'] ?? 'table',
                'capacity' => $item['capacity'] ?? 4,
                'is_reservable' => true,
                'is_active' => true,
                'geometry' => $item['geometry'],
                'style' => $item['style'] ?? null,
            ]);
        }

        foreach ($elements as $index => $element) {
            SchemeElement::create([
                'scheme_version_id' => $version->id,
                'stable_key' => $element['stable_key'],
                'type' => $element['type'],
                'label' => $element['label'] ?? null,
                'geometry' => $element['geometry'],
                'style' => $element['style'] ?? null,
                'sort_order' => $index + 1,
            ]);
        }

        return $version;
    }

    private function seedReservations(Collection $events, Collection $legacyTables): void
    {
        $sampleReservations = [
            [$events[0], 'Red zone', '4', 'Jordan Lee', false],
            [$events[0], 'Red zone', '12', 'Taylor Morgan', false],
            [$events[0], 'Red zone', '33', 'Casey Patel', true],
            [$events[0], 'Vip zone', '2', 'Avery Chen', false],
            [$events[0], 'Vip zone', '7', 'Morgan Studio', true],
            [$events[1], 'Red zone', '8', 'Riley Stone', false],
            [$events[1], 'Red zone', '51', 'Northwind Team', true],
            [$events[1], 'Vip zone', '1', 'Harper Group', false],
            [$events[2], 'Red zone', '22', 'Jamie Brooks', false],
            [$events[2], 'Vip zone', '5', 'Skyline Partners', true],
        ];

        foreach ($sampleReservations as [$event, $legacyZone, $label, $reservedBy, $isTemporary]) {
            $table = $legacyTables->get($this->legacyKey($legacyZone, $label));
            $schemeItem = SchemeItem::where('scheme_version_id', $event->scheme_version_id)
                ->where('legacy_table_id', $table->id)
                ->first();

            Reservation::create([
                'event_id' => $event->id,
                'table_id' => $table->id,
                'scheme_item_id' => $schemeItem->id,
                'reserved_by' => $reservedBy,
                'is_temporary' => $isTemporary,
            ]);
        }
    }

    private function indoorZones(): array
    {
        return [
            ['key' => 'main', 'name' => 'Main Floor', 'color' => '#f04438'],
            ['key' => 'gallery', 'name' => 'Gallery', 'color' => '#5b6cff'],
            ['key' => 'vip', 'name' => 'VIP Balcony', 'color' => '#f7c948'],
        ];
    }

    private function outdoorZones(): array
    {
        return [
            ['key' => 'patio', 'name' => 'Patio Tables', 'color' => '#2f80ed'],
            ['key' => 'garden', 'name' => 'Garden Tables', 'color' => '#27ae60'],
            ['key' => 'canopy', 'name' => 'Canopy Lounge', 'color' => '#f2994a'],
            ['key' => 'vip', 'name' => 'VIP Cabanas', 'color' => '#f2c94c'],
        ];
    }

    private function arenaZones(): array
    {
        return [
            ['key' => 'floor', 'name' => 'Floor', 'color' => '#3155d4'],
            ['key' => 'lower', 'name' => 'Lower Bowl', 'color' => '#8ea2ee'],
            ['key' => 'upper', 'name' => 'Upper Tier', 'color' => '#aeb5c2'],
            ['key' => 'vip', 'name' => 'VIP Packages', 'color' => '#f2c94c'],
        ];
    }

    private function indoorItems(): array
    {
        return [
            ...$this->gridItems(range(1, 44), 'main', 'Red zone', 270, 170, 11, 56, 58, 18, 'table', 4, 'indoor-main'),
            ...$this->gridItems(range(45, 72), 'main', 'Red zone', 325, 455, 7, 65, 58, 18, 'table', 4, 'indoor-lower'),
            ...$this->gridItems(range(73, 84), 'gallery', 'Red zone', 70, 220, 2, 66, 76, 20, 'table', 4, 'indoor-gallery-left'),
            ...$this->gridItems(range(85, 96), 'gallery', 'Red zone', 1000, 220, 2, 66, 76, 20, 'table', 4, 'indoor-gallery-right'),
            ...$this->gridItems(range(1, 1), 'vip', 'Vip zone', 552, 675, 1, 1, 1, 34, 'booth', 8, 'indoor-vip-center'),
            ...$this->gridItems([2, 4, 6, 8, 10], 'vip', 'Vip zone', 165, 230, 1, 1, 85, 24, 'booth', 6, 'indoor-vip-left'),
            ...$this->gridItems([3, 5, 7, 9], 'vip', 'Vip zone', 1035, 255, 1, 1, 92, 24, 'booth', 6, 'indoor-vip-right'),
        ];
    }

    private function outdoorItems(): array
    {
        return [
            ...$this->gridItems(range(1, 36), 'patio', 'Red zone', 210, 190, 9, 76, 64, 19, 'table', 4, 'outdoor-patio'),
            ...$this->gridItems(range(37, 70), 'garden', 'Red zone', 170, 510, 10, 82, 55, 18, 'table', 4, 'outdoor-garden'),
            ...$this->gridItems(range(71, 96), 'canopy', 'Red zone', 820, 170, 4, 72, 65, 18, 'table', 4, 'outdoor-canopy'),
            ...$this->gridItems(range(1, 10), 'vip', 'Vip zone', 830, 540, 5, 70, 70, 24, 'booth', 6, 'outdoor-vip'),
        ];
    }

    private function arenaItems(): array
    {
        return [
            ...$this->gridItems(range(1, 22), 'floor', 'Red zone', 365, 355, 6, 48, 46, 15, 'table', 4, 'arena-floor-left'),
            ...$this->gridItems(range(23, 44), 'floor', 'Red zone', 675, 355, 6, 48, 46, 15, 'table', 4, 'arena-floor-right'),
            ...$this->gridItems(range(45, 58), 'lower', 'Red zone', 125, 330, 4, 44, 50, 14, 'seat', 2, 'arena-lower-west'),
            ...$this->gridItems(range(59, 72), 'lower', 'Red zone', 895, 330, 4, 44, 50, 14, 'seat', 2, 'arena-lower-east'),
            ...$this->gridItems(range(73, 84), 'upper', 'Red zone', 365, 145, 4, 50, 48, 14, 'seat', 2, 'arena-upper-west'),
            ...$this->gridItems(range(85, 96), 'upper', 'Red zone', 685, 620, 4, 50, 48, 14, 'seat', 2, 'arena-upper-east'),
            ...$this->gridItems(range(1, 3), 'vip', 'Vip zone', 520, 260, 3, 55, 1, 22, 'booth', 6, 'arena-pit-a'),
            ...$this->gridItems(range(4, 6), 'vip', 'Vip zone', 520, 505, 3, 55, 1, 22, 'booth', 6, 'arena-pit-b'),
            ...$this->gridItems(range(7, 10), 'vip', 'Vip zone', 975, 520, 2, 75, 70, 24, 'booth', 8, 'arena-vip-packages'),
        ];
    }

    private function indoorElements(): array
    {
        return [
            $this->rectElement('stage', 'stage', 'Stage', 440, 35, 310, 84, '#e7e9ee', '#8f98a8'),
            $this->rectElement('red-bar', 'bar', 'Red Bar', 245, 42, 160, 62, '#fff', '#c5cad3'),
            $this->rectElement('central-bar', 'bar', 'Central Bar', 515, 455, 175, 135, '#f5f6f8', '#ccd2dc'),
            $this->rectElement('entrance', 'entrance', 'Entrance', 935, 690, 120, 70, '#dff8e7', '#5aa86d'),
            $this->rectElement('info', 'info', 'Info Desk', 430, 735, 340, 36, '#fff6d6', '#e7b84e'),
        ];
    }

    private function outdoorElements(): array
    {
        return [
            $this->rectElement('stage', 'stage', 'Garden Stage', 410, 45, 360, 88, '#172033', '#172033', '#fff'),
            $this->rectElement('pool', 'feature', 'Reflecting Pool', 470, 315, 260, 185, '#b8e3ee', '#70b6c8'),
            $this->rectElement('bar', 'bar', 'Outdoor Bar', 105, 80, 180, 72, '#fff5db', '#f2c94c'),
            $this->rectElement('entrance', 'entrance', 'Entrance', 40, 650, 150, 86, '#dff8e7', '#5aa86d'),
            $this->rectElement('firepit', 'feature', 'Fire Pit', 790, 405, 150, 85, '#ffe0c4', '#f2994a'),
        ];
    }

    private function arenaElements(): array
    {
        return [
            $this->ellipseElement('bowl-outline', 'section', null, 600, 410, 520, 320, '#e1e5eb', '#f8fafc'),
            $this->rectElement('stage', 'stage', 'Stage', 505, 80, 190, 74, '#171923', '#171923', '#fff'),
            $this->rectElement('floor', 'section', 'Floor', 335, 295, 530, 250, '#eef2ff', '#c7d2fe'),
            $this->rectElement('mix', 'feature', 'Mix', 560, 390, 84, 64, '#2b2d34', '#2b2d34', '#fff'),
        ];
    }

    private function gridItems(
        iterable $labels,
        string $zone,
        string $legacyZone,
        int $startX,
        int $startY,
        int $columns,
        int $gapX,
        int $gapY,
        int $radius,
        string $type,
        int $capacity,
        string $prefix,
    ): array {
        $items = [];

        foreach (array_values(is_array($labels) ? $labels : iterator_to_array($labels)) as $index => $label) {
            $items[] = [
                'zone' => $zone,
                'legacy_zone' => $legacyZone,
                'stable_key' => $prefix . '-' . Str::slug($legacyZone) . '-' . $label,
                'label' => (string) $label,
                'type' => $type,
                'capacity' => $capacity,
                'geometry' => [
                    'shape' => 'circle',
                    'x' => $startX + ($index % $columns) * $gapX,
                    'y' => $startY + intdiv($index, $columns) * $gapY,
                    'r' => $radius,
                ],
            ];
        }

        return $items;
    }

    private function rectElement(
        string $stableKey,
        string $type,
        ?string $label,
        int $x,
        int $y,
        int $width,
        int $height,
        string $fill,
        string $stroke,
        string $textColor = '#475467',
    ): array {
        return [
            'stable_key' => $stableKey,
            'type' => $type,
            'label' => $label,
            'geometry' => ['shape' => 'rect', 'x' => $x, 'y' => $y, 'w' => $width, 'h' => $height, 'rx' => 18],
            'style' => ['fill' => $fill, 'stroke' => $stroke, 'textColor' => $textColor],
        ];
    }

    private function ellipseElement(
        string $stableKey,
        string $type,
        ?string $label,
        int $cx,
        int $cy,
        int $rx,
        int $ry,
        string $fill,
        string $stroke,
    ): array {
        return [
            'stable_key' => $stableKey,
            'type' => $type,
            'label' => $label,
            'geometry' => ['shape' => 'ellipse', 'cx' => $cx, 'cy' => $cy, 'rx' => $rx, 'ry' => $ry],
            'style' => ['fill' => $fill, 'stroke' => $stroke],
        ];
    }

    private function legacyKey(string $zone, string $label): string
    {
        return Str::slug($zone) . ':' . $label;
    }
}
