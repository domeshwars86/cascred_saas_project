<?php

namespace App\Domains\Branch\DTO;

use App\Enums\BranchStatus;

final readonly class UpdateBranchDTO
{
    public function __construct(
        public string $name,
        public BranchStatus $status,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            status: BranchStatus::from($data['status']),
        );
    }
}
