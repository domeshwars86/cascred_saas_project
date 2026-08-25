<?php

namespace App\Domains\Employee\Http\Controllers;

use App\Domains\Branch\Models\Branch;
use App\Domains\Employee\Actions\CreateEmployeeAction;
use App\Domains\Employee\Actions\UpdateEmployeeAction;
use App\Domains\Employee\DTO\StoreEmployeeDTO;
use App\Domains\Employee\DTO\UpdateEmployeeDTO;
use App\Domains\Employee\Http\Requests\StoreEmployeeRequest;
use App\Domains\Employee\Http\Requests\UpdateEmployeeRequest;
use App\Domains\Employee\Models\Employee;
use App\Domains\Shared\Services\CurrentCompany;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class EmployeeController extends Controller
{
    public function index(): View
    {
        $employees = Employee::with(['user', 'branch'])
            ->latest()
            ->paginate(20);

        return view('employees.index', ['employees' => $employees]);
    }

    public function create(): View
    {
        $this->authorize('create', Employee::class);

        $companyId = app(CurrentCompany::class)->id();

        return view('employees.create', [
            'branches' => Branch::where('company_id', $companyId)->orderBy('name')->get(),
            'roles' => Role::where('company_id', $companyId)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreEmployeeRequest $request, CreateEmployeeAction $action): RedirectResponse
    {
        $employee = $action->handle(
            companyId: app(CurrentCompany::class)->id(),
            dto: StoreEmployeeDTO::fromArray($request->validated()),
        );

        return redirect()->route('employees.index')
            ->with('status', "Employee \"{$employee->user->name}\" added. A password-reset link was sent so they can set their own password.");
    }

    public function edit(Employee $employee): View
    {
        $this->authorize('update', $employee);

        $employee->load('user');

        return view('employees.edit', [
            'employee' => $employee,
            'branches' => Branch::where('company_id', $employee->company_id)->orderBy('name')->get(),
        ]);
    }

    public function update(Employee $employee, UpdateEmployeeRequest $request, UpdateEmployeeAction $action): RedirectResponse
    {
        $action->handle($employee, UpdateEmployeeDTO::fromArray($request->validated()));

        return redirect()->route('employees.index')->with('status', 'Employee updated.');
    }
}
