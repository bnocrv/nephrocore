<?php

namespace App\Http\Controllers\Admin\Base;

use App\Http\Requests\Base\SaveEmployeeRequest;
use App\Models\Base\Employee;
use App\Models\Base\Unit;

class EmployeeController extends BaseRegistryResourceController
{
    protected string $modelClass = Employee::class;

    protected string $requestClass = SaveEmployeeRequest::class;

    protected string $routeName = 'admin.base.employees';

    protected string $routeParameter = 'employee';

    protected string $viewDirectory = 'employees';

    protected string $title = 'Funcionario';

    protected string $pluralTitle = 'Funcionarios';

    protected string $auditPrefix = 'employee';

    protected array $relations = ['unit'];

    protected array $searchColumns = ['name', 'cpf', 'email', 'job_title', 'department'];

    protected array $columns = [
        'name' => 'Nome',
        'cpf' => 'CPF',
        'job_title' => 'Cargo',
        'department' => 'Setor',
        'unit.name' => 'Unidade',
        'is_active' => 'Status',
    ];

    protected array $fields = [
        ['name' => 'first_name', 'label' => 'Nome', 'required' => true],
        ['name' => 'last_name', 'label' => 'Sobrenome', 'required' => true],
        ['name' => 'cpf', 'label' => 'CPF', 'required' => true],
        ['name' => 'email', 'label' => 'E-mail', 'type' => 'email'],
        ['name' => 'phone', 'label' => 'Telefone'],
        ['name' => 'job_title', 'label' => 'Cargo', 'required' => true],
        ['name' => 'department', 'label' => 'Setor'],
        ['name' => 'hired_at', 'label' => 'Data de admissao', 'type' => 'date'],
        ['name' => 'unit_id', 'label' => 'Unidade', 'type' => 'select', 'options' => 'units'],
    ];

    protected function options(): array
    {
        return ['units' => Unit::query()->orderBy('name')->pluck('name', 'id')->all()];
    }
}
