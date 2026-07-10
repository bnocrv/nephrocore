<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Enums\SettingGroup;
use App\Modules\Administration\Models\SystemSetting;
use App\Modules\Administration\Services\SystemSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SystemSettingController extends Controller
{
    public function index(Request $request, SystemSettingService $service): View
    {
        $this->authorize('manage-settings');

        $group = $this->groupFromRequest($request);
        $settings = $service->maskSensitiveValues($service->getGroup($group->value));

        return view('pages.administration.settings.index', [
            'group' => $group,
            'groups' => SettingGroup::cases(),
            'settings' => $settings,
        ]);
    }

    public function update(Request $request, SystemSettingService $service): RedirectResponse
    {
        $this->authorize('manage-settings');

        $group = $this->groupFromRequest($request);
        $settings = SystemSetting::query()->global()->byGroup($group->value)->editable()->get();

        $validated = $request->validate([
            'settings' => ['array'],
            'settings.*' => ['nullable'],
        ]);

        $data = collect($validated['settings'] ?? [])
            ->only($settings->pluck('key'))
            ->all();

        $service->updateGroup($group->value, $data, $request);

        return redirect()
            ->route('administration.settings.index', ['group' => $group->value])
            ->with('status', 'Configuracoes atualizadas com auditoria e cache limpo.');
    }

    private function groupFromRequest(Request $request): SettingGroup
    {
        $group = $request->validate([
            'group' => ['nullable', Rule::in(array_map(fn (SettingGroup $group): string => $group->value, SettingGroup::cases()))],
        ])['group'] ?? SettingGroup::System->value;

        return SettingGroup::from($group);
    }
}
