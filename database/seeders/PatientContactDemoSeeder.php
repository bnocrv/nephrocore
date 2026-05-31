<?php

namespace Database\Seeders;

use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientContact;
use Illuminate\Database\Seeder;

class PatientContactDemoSeeder extends Seeder
{
    public function run(): void
    {
        Patient::query()->whereNotNull('unit_id')->limit(8)->get()->each(function (Patient $patient, int $index): void {
            $base = [
                'unit_id' => $patient->unit_id,
                'patient_id' => $patient->id,
                'country' => 'Brasil',
                'active' => true,
                'contact_allowed' => true,
                'created_by' => $patient->created_by,
                'updated_by' => $patient->updated_by,
            ];

            PatientContact::query()->updateOrCreate(
                ['patient_id' => $patient->id, 'full_name' => 'Maria Responsável '.$patient->id],
                $base + [
                    'preferred_name' => 'Maria',
                    'relationship_type' => 'mother',
                    'contact_type' => 'family',
                    'mobile_phone' => '(11) 90000-'.str_pad((string) ($index + 1000), 4, '0', STR_PAD_LEFT),
                    'is_primary' => true,
                    'is_emergency_contact' => true,
                    'is_legal_responsible' => true,
                    'can_receive_clinical_info' => true,
                    'can_pickup_documents' => true,
                    'preferred_contact_method' => 'whatsapp',
                ]
            );

            PatientContact::query()->updateOrCreate(
                ['patient_id' => $patient->id, 'full_name' => 'João Financeiro '.$patient->id],
                $base + [
                    'preferred_name' => 'João',
                    'relationship_type' => 'spouse',
                    'contact_type' => 'financial_responsible',
                    'email' => 'financeiro'.$patient->id.'@example.test',
                    'mobile_phone' => '(11) 98888-'.str_pad((string) ($index + 2000), 4, '0', STR_PAD_LEFT),
                    'is_financial_responsible' => true,
                    'can_receive_financial_info' => true,
                    'preferred_contact_method' => 'email',
                ]
            );
        });
    }
}
