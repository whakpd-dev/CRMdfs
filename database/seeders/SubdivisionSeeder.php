<?php

namespace Database\Seeders;

use App\Models\Subdivision;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SubdivisionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create the root subdivision if it doesn't exist
        if (!Subdivision::where('level', 1)->exists()) {
            Subdivision::create([
                'name' => 'Leadership',
                'parent_id' => null,
                'color' => '#FFD700', // Gold color reserved for root
                'level' => 1,
                'order' => 1,
            ]);
        }
    }
}
