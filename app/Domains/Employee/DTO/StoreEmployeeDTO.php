<?php

namespace App\Domains\Employee\DTO;

final readonly class StoreEmployeeDTO
{
    public function __construct(
        public string $name,
        public string $email,
        public string $designation,
        public ?int $branchId,
        public ?int $roleId,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            email: (string) $data['email'],
            designation: (string) $data['designation'],
            branchId: isset($data['branch_id']) && $data['branch_id'] !== '' ? (int) $data['branch_id'] : null,
            roleId: isset($data['role_id']) && $data['role_id'] !== '' ? (int) $data['role_id'] : null,
        );
    }
}
