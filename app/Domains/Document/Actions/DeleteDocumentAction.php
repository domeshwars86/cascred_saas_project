<?php

namespace App\Domains\Document\Actions;

use App\Domains\Document\Models\Document;

/**
 * Soft delete only (Document uses SoftDeletes) - the physical file on
 * disk is deliberately NOT removed, mirroring DeleteCustomerAction's
 * reasoning: this stays reversible, and financial/compliance records may
 * need the underlying document restorable even after a user "deletes"
 * it from the UI. A permanent physical purge is a separate concern (tied
 * to a force-delete/retention-policy job) not built speculatively here.
 */
class DeleteDocumentAction
{
    public function handle(Document $document): void
    {
        $document->delete();
    }
}
