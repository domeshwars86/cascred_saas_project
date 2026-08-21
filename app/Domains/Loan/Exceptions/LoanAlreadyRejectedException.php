<?php

namespace App\Domains\Loan\Exceptions;

use RuntimeException;

/**
 * Not one of CLAUDE.md #30's literal examples (LoanAlready{Approved,
 * Disbursed,Closed}Exception) but added for the same reason and in the
 * same spirit - that list is framed as "Examples," not exhaustive.
 */
class LoanAlreadyRejectedException extends RuntimeException {}
