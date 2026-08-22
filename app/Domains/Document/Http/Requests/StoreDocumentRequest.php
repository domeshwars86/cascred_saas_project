<?php

namespace App\Domains\Document\Http\Requests;

use App\Domains\Document\Models\Document;
use App\Enums\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Document::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', new Enum(DocumentType::class)],
            // jpg/png/pdf cover every document type CLAUDE.md #36 lists
            // (scanned IDs, photographs); 5MB keeps a single upload
            // reasonable without a real business need for larger files yet.
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }
}
