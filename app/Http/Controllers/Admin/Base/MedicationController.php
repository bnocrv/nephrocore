<?php

namespace App\Http\Controllers\Admin\Base;

use App\Http\Requests\Base\SaveMedicationRequest;
use App\Models\Base\Medication;

class MedicationController extends BaseRegistryResourceController
{
    protected string $modelClass = Medication::class;

    protected string $requestClass = SaveMedicationRequest::class;

    protected string $routeName = 'admin.base.medications';

    protected string $routeParameter = 'medication';

    protected string $viewDirectory = 'medications';

    protected string $title = 'Medicamento';

    protected string $pluralTitle = 'Medicamentos';

    protected string $auditPrefix = 'medication';

    protected array $searchColumns = ['name', 'active_ingredient', 'presentation'];

    protected array $columns = [
        'name' => 'Nome',
        'active_ingredient' => 'Principio ativo',
        'presentation' => 'Apresentacao',
        'unit_of_measure' => 'Unidade',
        'is_active' => 'Status',
    ];

    protected array $fields = [
        ['name' => 'name', 'label' => 'Nome', 'required' => true],
        ['name' => 'active_ingredient', 'label' => 'Principio ativo'],
        ['name' => 'presentation', 'label' => 'Apresentacao'],
        ['name' => 'unit_of_measure', 'label' => 'Unidade de medida', 'required' => true],
    ];
}
