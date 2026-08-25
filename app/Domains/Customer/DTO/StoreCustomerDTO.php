<?php

namespace App\Domains\Customer\DTO;

final readonly class StoreCustomerDTO
{
    public function __construct(
        public string $name,
        public string $phone,
        public int $branchId,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            phone: (string) $data['phone'],
            branchId: (int) $data['branch_id'],
        );
    }
}
