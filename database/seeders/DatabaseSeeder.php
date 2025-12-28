<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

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

        $companies = Company::factory(5)->create();

        $companies->each(function ($company) {
            $this->command->info("Generando flota para: " . $company->name);
            $vehicles = Vehicle::factory(50)->create(['company_id' => $company->id]);

            foreach ($vehicles as $vehicle) {
                $positions = [];

                $lat = -18.0146;
                $lng = -70.2536;

                $timestamp = Carbon::now()->subDay();
                //Test de correo

                for ($i = 0; $i < 2000; $i++) {
                    $lat += \rand(-50, 50) / 100000;
                    $lng += \rand(-50, 50) / 100000;

                    $timestamp->addSeconds(30);

                    $positions[] = [
                        'vehicle_id' => $vehicle->id,
                        'location' => DB::raw("ST_GeomFromText('POINT($lng $lat)', 4326)"),
                        'speed' => \rand(20, 90), // Entre 20 y 90 km/h
                        'heading' => \rand(0, 360),
                        'reported_at' => $timestamp->copy(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            foreach (array_chunk($positions, 1000) as $chunk) {
                DB::table('positions')->insert($chunk);
            }
        });
    }
}
