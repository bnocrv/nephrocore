<?php

namespace App\Http\Controllers\Admin\Base;

use App\Http\Requests\Base\SaveRoomRequest;
use App\Models\Base\Room;
use App\Models\Base\Unit;

class RoomController extends BaseRegistryResourceController
{
    protected string $modelClass = Room::class;

    protected string $requestClass = SaveRoomRequest::class;

    protected string $routeName = 'admin.base.rooms';

    protected string $routeParameter = 'room';

    protected string $viewDirectory = 'rooms';

    protected string $title = 'Sala';

    protected string $pluralTitle = 'Salas';

    protected string $auditPrefix = 'room';

    protected array $relations = ['unit'];

    protected array $searchColumns = ['name', 'type'];

    protected array $columns = [
        'unit.name' => 'Unidade',
        'name' => 'Sala',
        'capacity' => 'Capacidade',
        'type' => 'Tipo',
        'is_active' => 'Status',
    ];

    protected array $fields = [
        ['name' => 'unit_id', 'label' => 'Unidade', 'type' => 'select', 'options' => 'units', 'required' => true],
        ['name' => 'name', 'label' => 'Nome/numero', 'required' => true],
        ['name' => 'capacity', 'label' => 'Capacidade', 'type' => 'number', 'required' => true],
        ['name' => 'type', 'label' => 'Tipo', 'required' => true],
    ];

    protected function options(): array
    {
        return ['units' => Unit::query()->orderBy('name')->pluck('name', 'id')->all()];
    }
}
