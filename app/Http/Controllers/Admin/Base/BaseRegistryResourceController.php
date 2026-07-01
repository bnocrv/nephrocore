<?php

namespace App\Http\Controllers\Admin\Base;

use App\Http\Controllers\Controller;
use App\Services\Base\BaseRegistryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

abstract class BaseRegistryResourceController extends Controller
{
    protected string $modelClass;

    protected string $requestClass;

    protected string $routeName;

    protected string $routeParameter;

    protected string $viewDirectory;

    protected string $title;

    protected string $pluralTitle = '';

    protected string $auditPrefix;

    protected array $searchColumns = ['name'];

    protected array $relations = [];

    protected array $columns = [];

    protected array $fields = [];

    public function index(Request $request): View
    {
        $records = $this->query($request)
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view("base.{$this->viewDirectory}.index", $this->viewData([
            'records' => $records,
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
        ]));
    }

    public function create(): View
    {
        return view("base.{$this->viewDirectory}.create", $this->viewData([
            'record' => new $this->modelClass,
        ]));
    }

    public function store(Request $request, BaseRegistryService $service): RedirectResponse
    {
        $service->create($this->modelClass, $this->validated(), $request, $this->auditPrefix);

        return redirect()->route("{$this->routeName}.index")->with('status', "{$this->title} cadastrado com sucesso.");
    }

    public function show(Request $request): View
    {
        return view("base.{$this->viewDirectory}.show", $this->viewData([
            'record' => $this->findRecord($request),
        ]));
    }

    public function edit(Request $request): View
    {
        return view("base.{$this->viewDirectory}.edit", $this->viewData([
            'record' => $this->findRecord($request),
        ]));
    }

    public function update(Request $request, BaseRegistryService $service): RedirectResponse
    {
        $service->update($this->findRecord($request), $this->validated(), $request, $this->auditPrefix);

        return redirect()->route("{$this->routeName}.index")->with('status', "{$this->title} atualizado com sucesso.");
    }

    public function destroy(Request $request, BaseRegistryService $service): RedirectResponse
    {
        $service->delete($this->findRecord($request), $request, $this->auditPrefix);

        return redirect()->route("{$this->routeName}.index")->with('status', "{$this->title} removido com seguranca.");
    }

    protected function query(Request $request): Builder
    {
        return $this->modelClass::query()
            ->with($this->relations)
            ->when($request->string('search')->toString(), function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    foreach ($this->searchColumns as $column) {
                        $query->orWhere($column, 'like', "%{$search}%");
                    }
                });
            })
            ->when($request->string('status')->toString() !== '', function (Builder $query) use ($request): void {
                $query->where('is_active', $request->string('status')->toString() === 'active');
            });
    }

    protected function findRecord(Request $request): Model
    {
        return $this->modelClass::query()
            ->with($this->relations)
            ->findOrFail($request->route($this->routeParameter));
    }

    protected function validated(): array
    {
        /** @var FormRequest $request */
        $request = app($this->requestClass);
        $request->validateResolved();

        return $request->validated();
    }

    protected function viewData(array $data = []): array
    {
        return [
            ...$data,
            'title' => $this->title,
            'pluralTitle' => $this->pluralTitle ?: $this->title.'s',
            'routeName' => $this->routeName,
            'columns' => $this->columns,
            'fields' => $this->fields,
            'options' => $this->options(),
        ];
    }

    protected function options(): array
    {
        return [];
    }
}
