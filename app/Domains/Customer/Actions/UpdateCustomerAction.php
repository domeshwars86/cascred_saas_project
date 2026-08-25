<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Customer\DTO\UpdateCustomerDTO;
use App\Domains\Customer\Models\Customer;

class UpdateCustomerAction
{
    public function handle(Customer $customer, UpdateCustomerDTO $dto): Customer
    {
        $customer->update([
            'name' => $dto->name,
            'phone' => $dto->phone,
            'branch_id' => $dto->branchId,
            'status' => $dto->status,
        ]);

        return $customer;
    }
}
