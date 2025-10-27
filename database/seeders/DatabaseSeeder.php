<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        // \App\Models\User::factory(10)->create();

        // \App\Models\User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
        // Subject seeding now optional via env flag to prevent unwanted default subjects
        // Add to your .env: SEED_SUBJECTS=true to enable during migrate --seed
        if (env('SEED_SUBJECTS', false)) {
            $this->call([
                SubjectSeeder::class,
            ]);
        }
        
        // Update forms with payment amount if needed
        $this->call([
            UpdateFormsWithPaymentAmountSeeder::class,
        ]);
    }
}