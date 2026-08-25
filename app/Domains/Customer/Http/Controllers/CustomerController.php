<?php

namespace App\Domains\Customer\Http\Controllers;

use App\Domains\Branch\Models\Branch;
use App\Domains\Customer\Actions\CreateCustomerAction;
use App\Domains\Customer\Actions\DeleteCustomerAction;
use App\Domains\Customer\Actions\UpdateCustomerAction;
use App\Domains\Customer\DTO\StoreCustomerDTO;
use App\Domains\Customer\DTO\UpdateCustomerDTO;
use App\Domains\Customer\Http\Requests\StoreCustomerRequest;
use App\Domains\Customer\Http\Requests\UpdateCustomerRequest;
use App\Domains\Customer\Models\Customer;
use App\Domains\Shared\Services\CurrentCompany;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        $customers = Customer::with('branch')
            ->orderBy('name')
            ->paginate(20);

        return view('customers.index', ['customers' => $customers]);
    }

    public function create(): View
    {
        $this->authorize('create', Customer::class);

        $companyId = app(CurrentCompany::class)->id();

        return view('customers.create', [
            'branches' => Branch::where('company_id', $companyId)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreCustomerRequest $request, CreateCustomerAction $action): RedirectResponse
    {
        $customer = $action->handle(
            companyId: app(CurrentCompany::class)->id(),
            dto: StoreCustomerDTO::fromArray($request->validated()),
        );

        return redirect()->route('customers.index')->with('status', "Customer \"{$customer->name}\" created.");
    }

    public function edit(Customer $customer): View
    {
        $this->authorize('update', $customer);

        return view('customers.edit', [
            'customer' => $customer->load('portalAccount'),
            'branches' => Branch::where('company_id', $customer->company_id)->orderBy('name')->get(),
        ]);
    }

    public function update(Customer $customer, UpdateCustomerRequest $request, UpdateCustomerAction $action): RedirectResponse
    {
        $action->handle($customer, UpdateCustomerDTO::fromArray($request->validated()));

        return redirect()->route('customers.index')->with('status', 'Customer updated.');
    }

    public function destroy(Customer $customer, DeleteCustomerAction $action): RedirectResponse
    {
        $this->authorize('delete', $customer);

        $action->handle($customer);

        return redirect()->route('customers.index')->with('status', 'Customer deleted.');
    }
}
