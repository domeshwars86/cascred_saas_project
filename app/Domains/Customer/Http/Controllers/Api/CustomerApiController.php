<?php

namespace App\Domains\Customer\Http\Controllers\Api;

use App\Domains\Customer\Http\Resources\CustomerResource;
use App\Domains\Customer\Models\Customer;
use App\Http\Controllers\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Second API resource, following LoanApiController's shape exactly.
 * There's no web CustomerController::show() to mirror (the web resource
 * only registers index/create/store/edit/update/destroy - editing serves
 * the "view one customer" need for a human), but a read-only single-
 * resource fetch is still a normal, expected API capability regardless
 * of what the web UI happens to expose as a separate page. No Policy
 * check beyond BelongsToCompany's tenant scoping, matching index/show
 * on the Loan API and matching that reading a Customer isn't gated by
 * any specific permission elsewhere in this app either.
 */
class CustomerApiController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $customers = Customer::with('branch')
            ->orderBy('name')
            ->paginate(20);

        return CustomerResource::collection($customers);
    }

    public function show(Customer $customer): CustomerResource
    {
        $customer->load('branch');

        return new CustomerResource($customer);
    }
}
