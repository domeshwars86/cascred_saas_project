<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Customer\DTO\StoreCustomerDTO;
use App\Domains\Customer\Models\Customer;
use App\Enums\CustomerStatus;
use Illuminate\Support\Str;

class CreateCustomerAction
{
    public function handle(int $companyId, StoreCustomerDTO $dto): Customer
    {
        return Customer::create([
            'company_id' => $companyId,
            'branch_id' => $dto->branchId,
            'customer_code' => $this->uniqueCustomerCode($companyId),
            'name' => $dto->name,
            'phone' => $dto->phone,
            'status' => CustomerStatus::Active,
        ]);
    }

    private function uniqueCustomerCode(int $companyId): string
    {
        do {
            $code = 'CUST-'.strtoupper(Str::random(6));
        } while (Customer::where('company_id', $companyId)->where('customer_code', $code)->exists());

        return $code;
    }
}
