<?php

namespace App\Domains\Settings\Http\Controllers;

use App\Domains\Settings\Actions\UpdateCompanySettingAction;
use App\Domains\Settings\DTO\UpdateCompanySettingDTO;
use App\Domains\Settings\Http\Requests\UpdateCompanySettingRequest;
use App\Domains\Settings\Models\CompanySetting;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * A singleton resource (one settings row per Company, never a list of
 * many) - edit()/update() only, no index/create/destroy, the same
 * reasoning ReportController uses a raw permission string rather than a
 * Policy class for: there is no per-instance authorization nuance beyond
 * "does this user hold settings.update", so a Policy would add a layer
 * without adding value (CLAUDE.md #7).
 */
class SettingsController extends Controller
{
    public function edit(): View
    {
        $this->authorize(Permission::SettingsUpdate->value);

        $companyId = app(CurrentCompany::class)->id();

        return view('settings.edit', [
            'setting' => CompanySetting::where('company_id', $companyId)->first(),
        ]);
    }

    public function update(UpdateCompanySettingRequest $request, UpdateCompanySettingAction $action): RedirectResponse
    {
        $action->handle(
            companyId: app(CurrentCompany::class)->id(),
            dto: UpdateCompanySettingDTO::fromArray($request->validated()),
        );

        return redirect()->route('settings.edit')->with('status', 'Settings updated.');
    }
}
