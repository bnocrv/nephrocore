<?php

namespace App\Http\Controllers\Admin\Base;

use App\Http\Requests\Base\SaveUnitRequest;
use App\Models\Base\Unit;

class UnitController extends BaseRegistryResourceController
{
    protected string $modelClass = Unit::class;

    protected string $requestClass = SaveUnitRequest::class;

    protected string $routeName = 'admin.base.units';

    protected string $routeParameter = 'unit';

    protected string $viewDirectory = 'units';

    protected string $title = 'Unidade';

    protected string $pluralTitle = 'Unidades';

    protected string $auditPrefix = 'unit';

    protected array $searchColumns = ['name', 'legal_name', 'tax_id', 'technical_responsible'];

    protected array $columns = [
        'name' => 'Nome',
        'tax_id' => 'CNPJ',
        'technical_responsible' => 'Responsavel tecnico',
        'phone' => 'Telefone',
        'is_active' => 'Status',
    ];

    protected array $fields = [
        ['name' => 'name', 'label' => 'Nome', 'required' => true],
        ['name' => 'legal_name', 'label' => 'Razao social'],
        ['name' => 'tax_id', 'label' => 'CNPJ'],
        ['name' => 'address', 'label' => 'Endereco', 'required' => true],
        ['name' => 'phone', 'label' => 'Telefone'],
        ['name' => 'email', 'label' => 'E-mail', 'type' => 'email'],
        ['name' => 'technical_responsible', 'label' => 'Responsavel tecnico'],
    ];
}
