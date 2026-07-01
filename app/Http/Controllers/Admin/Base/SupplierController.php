<?php

namespace App\Http\Controllers\Admin\Base;

use App\Http\Requests\Base\SaveSupplierRequest;
use App\Models\Base\Supplier;

class SupplierController extends BaseRegistryResourceController
{
    protected string $modelClass = Supplier::class;

    protected string $requestClass = SaveSupplierRequest::class;

    protected string $routeName = 'admin.base.suppliers';

    protected string $routeParameter = 'supplier';

    protected string $viewDirectory = 'suppliers';

    protected string $title = 'Fornecedor';

    protected string $pluralTitle = 'Fornecedores';

    protected string $auditPrefix = 'supplier';

    protected array $searchColumns = ['name', 'tax_id', 'contact_name', 'email'];

    protected array $columns = [
        'name' => 'Nome',
        'tax_id' => 'CNPJ',
        'contact_name' => 'Contato',
        'phone' => 'Telefone',
        'is_active' => 'Status',
    ];

    protected array $fields = [
        ['name' => 'name', 'label' => 'Nome', 'required' => true],
        ['name' => 'tax_id', 'label' => 'CNPJ'],
        ['name' => 'contact_name', 'label' => 'Contato'],
        ['name' => 'phone', 'label' => 'Telefone'],
        ['name' => 'email', 'label' => 'E-mail', 'type' => 'email'],
        ['name' => 'address', 'label' => 'Endereco'],
    ];
}
