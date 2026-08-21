<?php

namespace App\Domains\Transaction\Exceptions;

use RuntimeException;

/**
 * A Transaction is an append-only ledger entry (CLAUDE.md #35: audit logs
 * should not be casually deleted - the same reasoning applies to ledger
 * entries, arguably more strongly). Thrown by Transaction::save() on an
 * existing row and Transaction::delete() unconditionally.
 */
class LedgerEntryIsImmutableException extends RuntimeException {}
