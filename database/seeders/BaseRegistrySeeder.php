<?php

namespace Database\Seeders;

use App\Models\Base\HealthInsuranceProvider;
use App\Models\Base\Room;
use App\Models\Base\Unit;
use Illuminate\Database\Seeder;

class BaseRegistrySeeder extends Seeder
{
    public function run(): void
    {
        $unit = Unit::firstOrCreate(
            ['name' => 'Unidade Matriz'],
            [
                'legal_name' => 'NephroCore Clinica de Nefrologia',
                'phone' => '(00) 0000-0000',
                'email' => 'contato@nephrocore.local',
                'is_active' => true,
            ]
        );

        Room::firstOrCreate(
            ['unit_id' => $unit->id, 'name' => 'Sala de Dialise 01'],
            ['type' => 'dialysis', 'is_active' => true]
        );

        HealthInsuranceProvider::firstOrCreate(
            ['name' => 'Particular'],
            ['registration_code' => 'PRIVATE', 'is_active' => true]
        );
    }
}
