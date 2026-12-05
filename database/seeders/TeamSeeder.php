<?php

namespace Database\Seeders;

use App\Models\Team;
use Illuminate\Database\Seeder;

class TeamSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['ITA', 'DATA', 'ITS', 'Corporate', 'Research', 'Other'] as $teamName) {
            Team::query()->firstOrCreate(['name' => $teamName]);
        }
    }
}
