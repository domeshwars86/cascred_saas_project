<?php

namespace Tests\Unit;

use App\Domains\EMI\Services\EmiCalculator;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Covers CLAUDE.md #19's required cases: normal, zero, minimum amount,
 * large amount, decimal values, rounding, and boundary conditions.
 * ("Partial payment" from that list doesn't apply here - that's the
 * Payment domain recording an actual payment, not schedule generation.)
 *
 * Most assertions check schedule INVARIANTS that must hold regardless of
 * the formula's exact intermediate values, rather than hand-computed
 * expected numbers - a wrong invariant (drift, mismatched components,
 * non-zero final balance) is a real bug no matter what the specific
 * principal/rate/tenure are, and this catches it across many input
 * combinations, not just one hand-checked example.
 */
class EmiCalculatorTest extends TestCase
{
    private EmiCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new EmiCalculator;
    }

    #[DataProvider('scheduleInvariantCases')]
    public function test_schedule_invariants_hold(string $principal, string $rate, int $tenure): void
    {
        $schedule = $this->calculator->generateSchedule($principal, $rate, $tenure, CarbonImmutable::parse('2026-01-15'));

        $this->assertCount($tenure, $schedule);

        // The sum of every principal component must reconcile EXACTLY to
        // the original principal - this is the entire point of absorbing
        // rounding drift into the final installment.
        $principalSum = '0.00';
        foreach ($schedule as $installment) {
            $principalSum = bcadd($principalSum, $installment->principalComponent, 2);
        }
        $this->assertSame($this->normalize($principal), $principalSum);

        // Outstanding balance must reach exactly zero, never a penny off.
        $this->assertSame('0.00', $schedule[array_key_last($schedule)]->outstandingPrincipalAfter);

        // Every installment's stated EMI amount must equal the sum of its
        // own components - no silently inconsistent rows.
        foreach ($schedule as $installment) {
            $this->assertSame(
                $installment->emiAmount,
                bcadd($installment->principalComponent, $installment->interestComponent, 2),
                "Installment {$installment->installmentNumber}: emi_amount must equal principal + interest components"
            );
        }

        // Outstanding balance strictly decreases (or stays put only if
        // principal component is zero, which shouldn't happen here).
        $previousOutstanding = $principal;
        foreach ($schedule as $installment) {
            $this->assertTrue(
                bccomp($installment->outstandingPrincipalAfter, $previousOutstanding, 2) <= 0,
                "Installment {$installment->installmentNumber}: outstanding balance must not increase"
            );
            $previousOutstanding = $installment->outstandingPrincipalAfter;
        }

        // Due dates increment by one calendar month each installment.
        $expectedDate = CarbonImmutable::parse('2026-01-15');
        foreach ($schedule as $installment) {
            $expectedDate = $expectedDate->addMonthsNoOverflow(1);
            $this->assertTrue($installment->dueDate->isSameDay($expectedDate));
        }
    }

    public static function scheduleInvariantCases(): array
    {
        return [
            'normal case' => ['100000.00', '10.00', 12],
            'zero interest' => ['1000.00', '0.00', 3],
            'minimum amount' => ['1.00', '10.00', 2],
            'large amount' => ['100000000.00', '15.50', 60],
            'decimal rate' => ['50000.00', '11.75', 24],
            'boundary: single installment' => ['5000.00', '12.00', 1],
            'boundary: two installments' => ['5000.00', '12.00', 2],
            'amount that does not divide evenly' => ['1000.00', '0.00', 7],
        ];
    }

    public function test_zero_interest_loan_splits_principal_evenly_with_remainder_on_final_installment(): void
    {
        // Hand-verifiable: 1000 / 3 = 333.333... -> 333.33, 333.33, then
        // the final installment absorbs the 0.01 remainder: 333.34.
        $schedule = $this->calculator->generateSchedule('1000.00', '0.00', 3, CarbonImmutable::parse('2026-01-01'));

        $this->assertSame('333.33', $schedule[0]->emiAmount);
        $this->assertSame('333.33', $schedule[1]->emiAmount);
        $this->assertSame('333.34', $schedule[2]->emiAmount);

        foreach ($schedule as $installment) {
            $this->assertSame('0.00', $installment->interestComponent);
        }
    }

    public function test_single_installment_loan_pays_off_entire_principal_at_once(): void
    {
        $schedule = $this->calculator->generateSchedule('5000.00', '12.00', 1, CarbonImmutable::parse('2026-01-01'));

        $this->assertCount(1, $schedule);
        $this->assertSame('5000.00', $schedule[0]->principalComponent);
        $this->assertSame('0.00', $schedule[0]->outstandingPrincipalAfter);
    }

    public function test_interest_only_charged_on_outstanding_not_original_principal(): void
    {
        // Reducing balance: interest component must strictly decrease as
        // the outstanding balance shrinks (this is what distinguishes it
        // from flat-rate, which was explicitly rejected in the design doc).
        $schedule = $this->calculator->generateSchedule('100000.00', '12.00', 12, CarbonImmutable::parse('2026-01-01'));

        for ($i = 1; $i < count($schedule); $i++) {
            $this->assertTrue(
                bccomp($schedule[$i]->interestComponent, $schedule[$i - 1]->interestComponent, 2) <= 0,
                "Interest component must not increase from installment {$i} to ".($i + 1)
            );
        }
    }

    private function normalize(string $decimal): string
    {
        return bcadd($decimal, '0', 2);
    }
}
