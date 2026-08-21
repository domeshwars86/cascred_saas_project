<?php

namespace App\Domains\EMI\Services;

use App\Domains\EMI\DTO\InstallmentBreakdown;
use Carbon\CarbonImmutable;

/**
 * Pure reducing-balance EMI schedule calculator - no database access, no
 * side effects. Implements docs/domains/loan-emi-calculation.md #1-#4
 * exactly: reducing balance, monthly rest, DECIMAL(18,2) throughout, EMI
 * rounded to the nearest rupee with all rounding drift absorbed into the
 * final installment so the schedule reconciles exactly to principal +
 * total interest - never a penny of silent drift.
 *
 * Uses bcmath for every arithmetic step, including the exponentiation in
 * the EMI formula. PHP floats cannot represent decimal fractions exactly
 * (CLAUDE.md #19: "Never use floating point arithmetic for financial
 * calculations") - bcmath does, at the cost of working with strings
 * throughout instead of native numeric types.
 */
class EmiCalculator
{
    /**
     * Internal working precision for intermediate bcmath operations.
     * Higher than the 2 decimal places actually stored, so rounding only
     * happens once, deliberately, at the point a value becomes a stored
     * component - not accumulated across several intermediate roundings.
     */
    private const int INTERNAL_SCALE = 10;

    private const int STORED_SCALE = 2;

    /**
     * @return array<int, InstallmentBreakdown>
     */
    public function generateSchedule(
        string $principal,
        string $annualRatePercent,
        int $tenureMonths,
        CarbonImmutable $disbursementDate,
    ): array {
        $monthlyRate = $this->monthlyRate($annualRatePercent);
        $emiAmount = $this->calculateEmi($principal, $monthlyRate, $tenureMonths);

        $schedule = [];
        $outstanding = $this->round($principal);

        for ($installmentNumber = 1; $installmentNumber <= $tenureMonths; $installmentNumber++) {
            $interestComponent = $this->round(bcmul($outstanding, $monthlyRate, self::INTERNAL_SCALE));

            $isFinalInstallment = $installmentNumber === $tenureMonths;

            if ($isFinalInstallment) {
                // Absorb all accumulated rounding drift here: pay off
                // exactly what remains, rather than the regular EMI
                // amount, so outstanding principal reaches exactly zero.
                $principalComponent = $outstanding;
                $installmentAmount = bcadd($principalComponent, $interestComponent, self::STORED_SCALE);
            } else {
                $principalComponent = bcsub($emiAmount, $interestComponent, self::STORED_SCALE);
                $installmentAmount = $emiAmount;
            }

            $outstanding = bcsub($outstanding, $principalComponent, self::STORED_SCALE);

            $schedule[] = new InstallmentBreakdown(
                installmentNumber: $installmentNumber,
                dueDate: $disbursementDate->addMonthsNoOverflow($installmentNumber),
                emiAmount: $installmentAmount,
                principalComponent: $principalComponent,
                interestComponent: $interestComponent,
                outstandingPrincipalAfter: $outstanding,
            );
        }

        return $schedule;
    }

    /**
     * Monthly interest rate as a decimal fraction (e.g. 12% annual -> 0.01
     * monthly), computed at internal precision.
     */
    private function monthlyRate(string $annualRatePercent): string
    {
        return bcdiv(
            bcdiv($annualRatePercent, '100', self::INTERNAL_SCALE),
            '12',
            self::INTERNAL_SCALE,
        );
    }

    /**
     * EMI = P x r x (1+r)^n / ((1+r)^n - 1), per
     * docs/domains/loan-emi-calculation.md #2. Falls back to simple
     * division for a zero-rate loan, where the formula above is undefined
     * (division by zero).
     */
    private function calculateEmi(string $principal, string $monthlyRate, int $tenureMonths): string
    {
        if (bccomp($monthlyRate, '0', self::INTERNAL_SCALE) === 0) {
            return $this->round(bcdiv($principal, (string) $tenureMonths, self::INTERNAL_SCALE));
        }

        $onePlusR = bcadd('1', $monthlyRate, self::INTERNAL_SCALE);
        $onePlusRPowN = bcpow($onePlusR, (string) $tenureMonths, self::INTERNAL_SCALE);

        $numerator = bcmul(bcmul($principal, $monthlyRate, self::INTERNAL_SCALE), $onePlusRPowN, self::INTERNAL_SCALE);
        $denominator = bcsub($onePlusRPowN, '1', self::INTERNAL_SCALE);

        return $this->round(bcdiv($numerator, $denominator, self::INTERNAL_SCALE));
    }

    /**
     * Round-half-up to STORED_SCALE decimal places. bcmath only
     * truncates (via its $scale parameter), it never rounds - adding half
     * of the smallest storable unit before truncating is the standard way
     * to get correct round-half-up behavior without ever converting
     * through a float.
     */
    private function round(string $value): string
    {
        $halfUnit = bcdiv('5', bcpow('10', (string) (self::STORED_SCALE + 1), 0), self::STORED_SCALE + 1);

        return bcadd($value, $halfUnit, self::STORED_SCALE);
    }
}
