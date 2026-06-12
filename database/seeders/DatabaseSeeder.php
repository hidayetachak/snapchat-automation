<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        Package::firstOrCreate(
            ['name' => 'Free Trial'],
            [
                'description'   => 'Starter access for new users. Admin can edit the limit and duration.',
                'price'         => 0,
                'lens_limit'    => 10,
                'duration_days' => 7,
                'is_active'     => true,
                'color'         => '#00d4ff',
                'features'      => ['Admin controlled trial limit', 'Limited starter access'],
            ]
        );
    }
}
