<?php

namespace App\Enums;

/**
 * Pending -> Approved -> Disbursed -> Closed, or Pending -> Rejected
 * (terminal). Transition validation (e.g. rejecting an already-disbursed
 * loan) belongs in dedicated Actions (ApproveLoanAction, etc. per
 * CLAUDE.md #27) when the approval workflow is built, not in this enum.
 */
enum LoanStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Disbursed = 'disbursed';
    case Closed = 'closed';
}
