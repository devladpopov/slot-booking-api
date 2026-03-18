<?php

namespace Database\Seeders;

use App\Models\Slot;
use Illuminate\Database\Seeder;

class SlotSeeder extends Seeder
{
    public function run(): void
    {
        $slots = [
            ['name' => 'Moscow - Spb (Morning)', 'date' => '2026-03-20', 'capacity' =>5],
            ['name' => 'Moscow - Spb (Evening)', 'date' => '2026-03-20', 'capacity' =>3],
            ['name' => 'Moscow - Kazan', 'date' => '2026-03-21', 'capacity' =>8],
            ['name' => 'Moscow - Ekaterinburg', 'date' => '2026-03-22', 'capacity' =>6],
            ['name' => 'Spb - Novosibirsk', 'date' => '2026-03-22', 'capacity' =>4],
            ['name' => 'Kazan - Samara', 'date' => '2026-03-22', 'capacity' =>10],
            ['name' => 'Moscow - Rostov (Express)', 'date' => '2026-03-23', 'capacity' =>2],
            ['name' => 'Spb - Moscow (Night)', 'date' => '2026-03-23', 'capacity' =>7],
        ];

        foreach ($slots as $slot) {
            Slot::create([
                ...$slot,
                'remaining' => $slot['capacity'],
            ]);
        }
    }
}
