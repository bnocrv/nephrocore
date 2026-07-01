<?php

namespace App\Http\Controllers\Admin\Base;

use App\Http\Requests\Base\SaveSupplyRequest;
use App\Models\Base\Supply;

class SupplyController extends BaseRegistryResourceController
{
    protected string $modelClass = Supply::class;

    protected string $requestClass = SaveSupplyRequest::class;

    protected string $routeName = 'admin.base.supplies';

    protected string $routeParameter = 'supply';

    protected string $viewDirectory = 'supplies';

    protected string $title = 'Material/Insumo';

    protected string $pluralTitle = 'Materiais/Insumos';

    protected string $auditPrefix = 'supply';

    protected array $searchColumns = ['name', 'category', 'unit_of_measure'];

    protected array $columns = [
        'name' => 'Nome',
        'category' => 'Categoria',
        'unit_of_measure' => 'Unidade',
        'minimum_stock' => 'Estoque minimo',
        'is_active' => 'Status',
    ];

    protected array $fields = [
        ['name' => 'name', 'label' => 'Nome', 'required' => true],
        ['name' => 'category', 'label' => 'Categoria'],
        ['name' => 'unit_of_measure', 'label' => 'Unidade de medida', 'required' => true],
        ['name' => 'minimum_stock', 'label' => 'Estoque minimo', 'type' => 'number', 'required' => true],
    ];
}
