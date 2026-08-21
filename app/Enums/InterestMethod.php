<?php

namespace App\Enums;

/**
 * Only ReducingBalance is confirmed/used today (see
 * docs/domains/loan-emi-calculation.md #1). This is an explicit field
 * rather than a hardcoded assumption specifically so flat-rate support
 * (relevant to individual money lenders per CLAUDE.md #1) can be added as
 * a new case later without a schema change - not because it's needed yet.
 */
enum InterestMethod: string
{
    case ReducingBalance = 'reducing_balance';
}
