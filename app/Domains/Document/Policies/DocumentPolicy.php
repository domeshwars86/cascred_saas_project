<?php

namespace App\Domains\Document\Policies;

use App\Domains\Document\Models\Document;
use App\Enums\Permission;
use App\Models\User;

/**
 * document.upload/view/delete are new permissions, added alongside this
 * Policy - unlike report.view/customer.delete, there is no pre-existing
 * unused enum case here.
 *
 * "create" (upload) deliberately takes no Document instance - a document
 * doesn't exist yet at that point. Which Customer it's being uploaded
 * against is checked separately in DocumentController via tenant-scoped
 * route model binding (the same 404-not-403 pattern already used for
 * Loan/Branch/Customer), not here.
 */
class DocumentPolicy
{
    public function create(User $user): bool
    {
        return $user->can(Permission::DocumentUpload->value);
    }

    public function view(User $user, Document $document): bool
    {
        return $user->can(Permission::DocumentView->value) && $user->company_id === $document->company_id;
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->can(Permission::DocumentDelete->value) && $user->company_id === $document->company_id;
    }
}
