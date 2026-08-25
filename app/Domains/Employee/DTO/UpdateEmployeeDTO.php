<?php

namespace App\Domains\Employee\DTO;

use App\Enums\EmployeeStatus;

final readonly class UpdateEmployeeDTO
{
    public function __construct(
        public string $designation,
        public ?int $branchId,
        public EmployeeStatus $status,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            designation: (string) $data['designation'],
            branchId: isset($data['branch_id']) && $data['branch_id'] !== '' ? (int) $data['branch_id'] : null,
            status: EmployeeStatus::from($data['status']),
        );
    }
}
