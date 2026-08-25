<?php

namespace App\Domains\Customer\DTO;

use App\Enums\CustomerStatus;

final readonly class UpdateCustomerDTO
{
    public function __construct(
        public string $name,
        public string $phone,
        public int $branchId,
        public CustomerStatus $status,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            phone: (string) $data['phone'],
            branchId: (int) $data['branch_id'],
            status: CustomerStatus::from($data['status']),
        );
    }
}
