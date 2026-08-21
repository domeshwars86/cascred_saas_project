<?php

namespace App\Domains\Payment\Exceptions;

use RuntimeException;

/**
 * Per CLAUDE.md #30 - a meaningful domain exception, not a generic one, for
 * known payment-processing failures: a non-positive amount, or an amount
 * exceeding what's currently outstanding across the loan's eligible
 * installments.
 *
 * The "exceeds outstanding" case is deliberately NOT treated as a
 * prepayment (docs/domains/loan-emi-calculation.md #7 requires presenting
 * an explicit tenure-shorten-vs-EMI-reduce choice at the point of
 * prepayment) - silently applying the excess as a vague principal
 * reduction here would bypass that confirmed design. This exception
 * forces the caller to a separate, not-yet-built prepayment flow instead
 * of guessing.
 */
class InvalidPaymentException extends RuntimeException {}
