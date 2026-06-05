<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Table;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminRole = Role::updateOrCreate(
            ['name' => 'Admin'],
            ['description' => 'Can manage demo events, reservations, and tables.'],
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

        Reservation::query()->delete();
        Event::withTrashed()->get()->each->forceDelete();
        Table::query()->delete();

        $tables = collect();

        for ($i = 1; $i <= 96; $i++) {
            $tables->push(Table::create([
                'label' => (string) $i,
                'zone' => 'Red zone',
                'x' => 0,
                'y' => 0,
            ]));
        }

        for ($i = 1; $i <= 10; $i++) {
            $tables->push(Table::create([
                'label' => (string) $i,
                'zone' => 'Vip zone',
                'x' => 0,
                'y' => 0,
            ]));
        }

        $events = collect([
            Event::create([
                'name' => 'Rooftop Jazz Night',
                'date' => now()->addDays(7)->toDateString(),
            ]),
            Event::create([
                'name' => 'Summer Tasting Social',
                'date' => now()->addDays(14)->toDateString(),
            ]),
            Event::create([
                'name' => 'Acoustic Dinner Session',
                'date' => now()->addDays(23)->toDateString(),
            ]),
        ]);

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

        foreach ($sampleReservations as [$event, $zone, $label, $reservedBy, $isTemporary]) {
            $table = $tables->first(fn (Table $table) => $table->zone === $zone && $table->label === $label);

            Reservation::create([
                'event_id' => $event->id,
                'table_id' => $table->id,
                'reserved_by' => $reservedBy,
                'is_temporary' => $isTemporary,
            ]);
        }
    }
}
