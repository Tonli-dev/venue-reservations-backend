<?php

namespace Database\Seeders;

use App\Models\Table;
use Illuminate\Database\Seeder;

class TablesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        for ($i = 1; $i <= 96; $i++) {
            Table::updateOrCreate(
                ['label' => (string) $i, 'zone' => 'Red zone'],
                ['x' => 0, 'y' => 0],
            );
        }

        for ($i = 1; $i <= 10; $i++) {
            Table::updateOrCreate(
                ['label' => (string) $i, 'zone' => 'Vip zone'],
                ['x' => 0, 'y' => 0],
            );
        }
    }
}
