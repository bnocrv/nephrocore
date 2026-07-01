<?php

namespace Database\Seeders;

use App\Modules\Clinical\Enums\ExamCategory;
use App\Modules\Clinical\Enums\ExamRequestPriority;
use App\Modules\Clinical\Enums\ExamSampleType;
use App\Modules\Clinical\Models\ExamCatalogItem;
use Illuminate\Database\Seeder;

class ExamCatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->items() as $item) {
            ExamCatalogItem::query()->updateOrCreate(
                ['name' => $item['name']],
                $item + ['active' => true, 'default_priority' => ExamRequestPriority::Routine->value]
            );
        }
    }

    private function items(): array
    {
        return [
            ['code' => 'HEM', 'name' => 'Hemograma', 'category' => ExamCategory::Hematology->value, 'sample_type' => ExamSampleType::Blood->value],
            ['code' => 'URE-PRE', 'name' => 'Ureia pré', 'category' => ExamCategory::Biochemistry->value, 'sample_type' => ExamSampleType::Serum->value, 'unit_of_measure' => 'mg/dL'],
            ['code' => 'URE-POS', 'name' => 'Ureia pós', 'category' => ExamCategory::Biochemistry->value, 'sample_type' => ExamSampleType::Serum->value, 'unit_of_measure' => 'mg/dL'],
            ['code' => 'CRE', 'name' => 'Creatinina', 'category' => ExamCategory::Biochemistry->value, 'sample_type' => ExamSampleType::Serum->value, 'unit_of_measure' => 'mg/dL'],
            ['code' => 'K', 'name' => 'Potássio', 'category' => ExamCategory::Electrolytes->value, 'sample_type' => ExamSampleType::Serum->value, 'unit_of_measure' => 'mEq/L', 'reference_range' => '3,5 - 5,1'],
            ['code' => 'NA', 'name' => 'Sódio', 'category' => ExamCategory::Electrolytes->value, 'sample_type' => ExamSampleType::Serum->value, 'unit_of_measure' => 'mEq/L', 'reference_range' => '135 - 145'],
            ['code' => 'CA', 'name' => 'Cálcio', 'category' => ExamCategory::Electrolytes->value, 'sample_type' => ExamSampleType::Serum->value, 'unit_of_measure' => 'mg/dL'],
            ['code' => 'P', 'name' => 'Fósforo', 'category' => ExamCategory::Electrolytes->value, 'sample_type' => ExamSampleType::Serum->value, 'unit_of_measure' => 'mg/dL'],
            ['code' => 'PTH', 'name' => 'PTH', 'category' => ExamCategory::Hormones->value, 'sample_type' => ExamSampleType::Serum->value, 'unit_of_measure' => 'pg/mL'],
            ['code' => 'FER', 'name' => 'Ferritina', 'category' => ExamCategory::Biochemistry->value, 'sample_type' => ExamSampleType::Serum->value, 'unit_of_measure' => 'ng/mL'],
            ['code' => 'TSAT', 'name' => 'Saturação de Transferrina', 'category' => ExamCategory::Biochemistry->value, 'sample_type' => ExamSampleType::Serum->value, 'unit_of_measure' => '%'],
            ['code' => 'ALB', 'name' => 'Albumina', 'category' => ExamCategory::Biochemistry->value, 'sample_type' => ExamSampleType::Serum->value, 'unit_of_measure' => 'g/dL'],
            ['code' => 'GLI', 'name' => 'Glicemia', 'category' => ExamCategory::Biochemistry->value, 'sample_type' => ExamSampleType::Serum->value, 'unit_of_measure' => 'mg/dL', 'requires_fasting' => true],
            ['code' => 'HBSAG', 'name' => 'HBsAg', 'category' => ExamCategory::Serology->value, 'sample_type' => ExamSampleType::Serum->value],
            ['code' => 'HCV', 'name' => 'Anti-HCV', 'category' => ExamCategory::Serology->value, 'sample_type' => ExamSampleType::Serum->value],
            ['code' => 'HIV', 'name' => 'HIV', 'category' => ExamCategory::Serology->value, 'sample_type' => ExamSampleType::Serum->value],
        ];
    }
}
