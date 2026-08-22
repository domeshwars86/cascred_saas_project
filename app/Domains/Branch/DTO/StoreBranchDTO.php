<?php

namespace App\Domains\Branch\DTO;

final readonly class StoreBranchDTO
{
    public function __construct(
        public string $name,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(name: (string) $data['name']);
    }
}
