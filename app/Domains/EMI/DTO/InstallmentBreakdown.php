<?php

namespace App\Domains\EMI\DTO;

use Carbon\CarbonImmutable;

/**
 * One computed row of an EMI schedule, before persistence. All monetary
 * values are decimal strings (2 decimal places) - never float, per
 * CLAUDE.md #19.
 */
final readonly class InstallmentBreakdown
{
    public function __construct(
        public int $installmentNumber,
        public CarbonImmutable $dueDate,
        public string $emiAmount,
        public string $principalComponent,
        public string $interestComponent,
        public string $outstandingPrincipalAfter,
    ) {}
}
