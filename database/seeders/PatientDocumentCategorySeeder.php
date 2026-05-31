<?php

namespace Database\Seeders;

use App\Modules\Clinical\Models\PatientDocumentCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PatientDocumentCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Documento de Identificação', 'icon' => 'file-text', 'color' => 'blue', 'is_required' => true],
            ['name' => 'Termo de Consentimento', 'icon' => 'shield-check', 'color' => 'emerald', 'requires_approval' => true, 'is_required' => true],
            ['name' => 'Exame Laboratorial', 'icon' => 'database', 'color' => 'violet', 'requires_expiration_date' => true],
            ['name' => 'Laudo Médico', 'icon' => 'file-heart', 'color' => 'red', 'requires_approval' => true],
            ['name' => 'Prescrição', 'icon' => 'file-text', 'color' => 'amber', 'requires_expiration_date' => true],
            ['name' => 'Documento do Convênio', 'icon' => 'receipt', 'color' => 'slate', 'requires_expiration_date' => true],
            ['name' => 'Documento Administrativo', 'icon' => 'files', 'color' => 'zinc'],
            ['name' => 'Outros', 'icon' => 'file', 'color' => 'slate'],
        ];

        foreach ($categories as $index => $data) {
            PatientDocumentCategory::query()->updateOrCreate([
                'slug' => Str::slug($data['name']),
                'unit_id' => null,
            ], [
                'uuid' => PatientDocumentCategory::query()->where('slug', Str::slug($data['name']))->value('uuid') ?: (string) Str::uuid(),
                'name' => $data['name'],
                'description' => 'Categoria inicial para gestão documental enterprise.',
                'icon' => $data['icon'],
                'color' => $data['color'],
                'requires_expiration_date' => (bool) ($data['requires_expiration_date'] ?? false),
                'requires_approval' => (bool) ($data['requires_approval'] ?? false),
                'is_required' => (bool) ($data['is_required'] ?? false),
                'active' => true,
                'sort_order' => $index + 1,
                'metadata' => ['seeded' => true],
            ]);
        }
    }
}
