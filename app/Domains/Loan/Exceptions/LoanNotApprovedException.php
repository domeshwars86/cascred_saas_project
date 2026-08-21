<?php

namespace App\Domains\Loan\Exceptions;

use RuntimeException;

/**
 * Thrown when attempting to disburse a Loan that hasn't been approved yet
 * (still Pending, or was Rejected). Named for the specific rule being
 * broken, per CLAUDE.md #30, rather than reusing LoanAlreadyRejectedException
 * for a case that isn't really about rejection.
 */
class LoanNotApprovedException extends RuntimeException {}
