<?php

namespace App\Domains\Customer\Http\Requests\Portal;

use App\Enums\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

/**
 * Deliberately NOT the staff StoreDocumentRequest, even though the
 * validation rules are identical - that one's authorize() calls
 * $this->user()->can('create', Document::class), which resolves
 * DocumentPolicy::create(User $user) and would TypeError against a
 * CustomerAccount (DocumentPolicy type-hints App\Models\User
 * specifically, and CustomerAccount is not one). Authorization here is
 * just "the auth:customer route middleware already gated this" - the
 * same reasoning PortalLoginRequest's authorize() returns true for -
 * there is no permission system on the customer side to check.
 */
class PortalStoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', new Enum(DocumentType::class)],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }
}
