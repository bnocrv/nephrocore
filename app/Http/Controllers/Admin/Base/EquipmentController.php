<?php

namespace App\Http\Controllers\Admin\Base;

use App\Http\Requests\Base\SaveEquipmentRequest;
use App\Models\Base\Equipment;
use App\Models\Base\Room;
use App\Models\Base\Unit;

class EquipmentController extends BaseRegistryResourceController
{
    protected string $modelClass = Equipment::class;

    protected string $requestClass = SaveEquipmentRequest::class;

    protected string $routeName = 'admin.base.equipment';

    protected string $routeParameter = 'equipment';

    protected string $viewDirectory = 'equipment';

    protected string $title = 'Equipamento';

    protected string $pluralTitle = 'Equipamentos';

    protected string $auditPrefix = 'equipment';

    protected array $relations = ['unit', 'room'];

    protected array $searchColumns = ['name', 'serial_number', 'manufacturer', 'model', 'status'];

    protected array $columns = [
        'name' => 'Nome',
        'serial_number' => 'Serie',
        'unit.name' => 'Unidade',
        'room.name' => 'Sala',
        'status' => 'Status',
        'next_maintenance_at' => 'Proxima manutencao',
    ];

    protected array $fields = [
        ['name' => 'unit_id', 'label' => 'Unidade', 'type' => 'select', 'options' => 'units', 'required' => true],
        ['name' => 'room_id', 'label' => 'Sala', 'type' => 'select', 'options' => 'rooms'],
        ['name' => 'name', 'label' => 'Nome', 'required' => true],
        ['name' => 'serial_number', 'label' => 'Numero de serie'],
        ['name' => 'manufacturer', 'label' => 'Fabricante'],
        ['name' => 'model', 'label' => 'Modelo'],
        ['name' => 'type', 'label' => 'Tipo', 'required' => true],
        ['name' => 'status', 'label' => 'Status', 'required' => true],
        ['name' => 'next_maintenance_at', 'label' => 'Proxima manutencao', 'type' => 'date'],
    ];

    protected function options(): array
    {
        return [
            'units' => Unit::query()->orderBy('name')->pluck('name', 'id')->all(),
            'rooms' => Room::query()->with('unit')->orderBy('name')->get()->mapWithKeys(
                fn (Room $room): array => [$room->id => $room->name.' - '.$room->unit?->name]
            )->all(),
        ];
    }
}
