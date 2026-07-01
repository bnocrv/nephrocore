<?php

namespace App\Http\Controllers\Admin\Base;

use App\Http\Requests\Base\SaveHealthInsuranceProviderRequest;
use App\Models\Base\HealthInsuranceProvider;

class HealthInsuranceProviderController extends BaseRegistryResourceController
{
    protected string $modelClass = HealthInsuranceProvider::class;

    protected string $requestClass = SaveHealthInsuranceProviderRequest::class;

    protected string $routeName = 'admin.base.health-insurance-providers';

    protected string $routeParameter = 'health_insurance_provider';

    protected string $viewDirectory = 'health-insurance-providers';

    protected string $title = 'Convenio';

    protected string $pluralTitle = 'Convenios';

    protected string $auditPrefix = 'health_insurance_provider';

    protected array $searchColumns = ['name', 'tax_id', 'ans_code', 'registration_code', 'email'];

    protected array $columns = [
        'name' => 'Nome',
        'tax_id' => 'CNPJ',
        'ans_code' => 'Codigo ANS',
        'phone' => 'Telefone',
        'is_active' => 'Status',
    ];

    protected array $fields = [
        ['name' => 'name', 'label' => 'Nome', 'required' => true],
        ['name' => 'tax_id', 'label' => 'CNPJ'],
        ['name' => 'ans_code', 'label' => 'Codigo ANS'],
        ['name' => 'registration_code', 'label' => 'Codigo interno'],
        ['name' => 'phone', 'label' => 'Telefone'],
        ['name' => 'email', 'label' => 'E-mail', 'type' => 'email'],
    ];
}
