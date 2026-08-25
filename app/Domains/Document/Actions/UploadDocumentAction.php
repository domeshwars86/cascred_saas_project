<?php

namespace App\Domains\Document\Actions;

use App\Domains\Document\DTO\StoreDocumentDTO;
use App\Domains\Document\Models\Document;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Stores the uploaded file on the private "local" disk under a
 * server-generated (UUID) filename - never the customer-supplied
 * filename - so a document's storage location can't be guessed and
 * collisions can't overwrite another company's file. CLAUDE.md #36:
 * "Never expose sensitive documents through predictable public URLs."
 */
class UploadDocumentAction
{
    public function handle(int $companyId, StoreDocumentDTO $dto, UploadedFile $file, ?int $uploadedByUserId): Document
    {
        $filename = Str::uuid().'.'.$file->extension();

        $path = $file->storeAs(
            "documents/{$companyId}/{$dto->customerId}",
            $filename,
            'local',
        );

        return Document::create([
            'company_id' => $companyId,
            'customer_id' => $dto->customerId,
            'uploaded_by_user_id' => $uploadedByUserId,
            'type' => $dto->type,
            'original_filename' => $file->getClientOriginalName(),
            'disk_path' => $path,
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ]);
    }
}
