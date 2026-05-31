<?php

namespace Database\Seeders;

use App\Modules\Clinical\Models\DiagnosticCodeReference;
use Illuminate\Database\Seeder;

class DiagnosticCodeReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['cid10', 'N18', 'Doença renal crônica', 'Nefrologia'],
            ['cid10', 'N18.5', 'Doença renal crônica estágio 5', 'Nefrologia'],
            ['cid10', 'I10', 'Hipertensão essencial', 'Cardiovascular'],
            ['cid10', 'E11', 'Diabetes mellitus tipo 2', 'Endócrino'],
            ['cid10', 'I50', 'Insuficiência cardíaca', 'Cardiovascular'],
            ['cid10', 'B18.2', 'Hepatite viral C crônica', 'Infeccioso'],
            ['ciap2', 'U99', 'Doença urinária, outra', 'Urinário'],
            ['ciap2', 'K86', 'Hipertensão sem complicações', 'Cardiovascular'],
            ['ciap2', 'T90', 'Diabetes não insulinodependente', 'Endócrino'],
            ['ciap2', 'K77', 'Insuficiência cardíaca', 'Cardiovascular'],
        ];

        foreach ($items as [$system, $code, $description, $category]) {
            DiagnosticCodeReference::query()->updateOrCreate(
                ['code_system' => $system, 'code' => $code],
                ['short_description' => $description, 'full_description' => $description, 'category' => $category, 'active' => true]
            );
        }
    }
}
