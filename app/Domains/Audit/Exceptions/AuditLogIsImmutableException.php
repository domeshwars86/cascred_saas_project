<?php

namespace App\Domains\Audit\Exceptions;

use RuntimeException;

/**
 * CLAUDE.md #35: "Audit logs should not be casually deleted." Same
 * immutability contract as App\Domains\Transaction\Models\Transaction -
 * an audit trail deserves at least the same protection as a financial
 * ledger, arguably more, since it's what #35 is specifically about.
 */
class AuditLogIsImmutableException extends RuntimeException {}
