<?php

namespace App\Domains\Document\DTO;

use App\Enums\DocumentType;

final readonly class StoreDocumentDTO
{
    public function __construct(
        public int $customerId,
        public DocumentType $type,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            customerId: (int) $data['customer_id'],
            type: DocumentType::from($data['type']),
        );
    }
}
