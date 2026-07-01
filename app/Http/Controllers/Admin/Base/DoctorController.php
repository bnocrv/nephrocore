<?php

namespace App\Http\Controllers\Admin\Base;

use App\Http\Requests\Base\SaveDoctorRequest;
use App\Models\Base\Doctor;

class DoctorController extends BaseRegistryResourceController
{
    protected string $modelClass = Doctor::class;

    protected string $requestClass = SaveDoctorRequest::class;

    protected string $routeName = 'admin.base.doctors';

    protected string $routeParameter = 'doctor';

    protected string $viewDirectory = 'doctors';

    protected string $title = 'Medico';

    protected string $pluralTitle = 'Medicos';

    protected string $auditPrefix = 'doctor';

    protected array $searchColumns = ['name', 'crm', 'crm_state', 'specialty', 'email'];

    protected array $columns = [
        'name' => 'Nome',
        'crm' => 'CRM',
        'crm_state' => 'UF',
        'specialty' => 'Especialidade',
        'phone' => 'Telefone',
        'is_active' => 'Status',
    ];

    protected array $fields = [
        ['name' => 'name', 'label' => 'Nome', 'required' => true],
        ['name' => 'crm', 'label' => 'CRM', 'required' => true],
        ['name' => 'crm_state', 'label' => 'UF do CRM', 'required' => true],
        ['name' => 'specialty', 'label' => 'Especialidade', 'required' => true],
        ['name' => 'phone', 'label' => 'Telefone'],
        ['name' => 'email', 'label' => 'E-mail', 'type' => 'email'],
    ];
}
