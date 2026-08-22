<?php

namespace Tests\Feature;

use App\Domains\Company\Models\Company;
use App\Domains\EMI\Actions\MarkOverdueInstallmentsAction;
use App\Domains\EMI\Models\EmiInstallment;
use App\Domains\Settings\Models\CompanySetting;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\InstallmentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * docs/domains/loan-emi-calculation.md #8-9 (confirmed): an installment
 * is overdue once its due date is more than the company's
 * grace_period_days in the past, and a one-time penalty (percentage of
 * the outstanding amount) is charged the first time that happens.
 */
class MarkOverdueInstallmentsActionTest extends TestCase
{
    use RefreshDatabase;

    private function installment(Company $company, string $dueDate, array $overrides = []): EmiInstallment
    {
        app(CurrentCompany::class)->set($company);

        return EmiInstallment::factory()->for($company)->create(array_merge([
            'due_date' => $dueDate,
            'emi_amount' => '1000.00',
            'principal_component' => '900.00',
            'interest_component' => '100.00',
            'status' => InstallmentStatus::Pending,
        ], $overrides));
    }

    public function test_an_installment_still_within_its_grace_period_is_not_marked_overdue(): void
    {
        $company = Company::factory()->create();
        CompanySetting::factory()->for($company)->create(['grace_period_days' => 3]);
        $installment = $this->installment($company, Carbon::today()->subDays(2)->toDateString());

        app(MarkOverdueInstallmentsAction::class)->handle();

        $this->assertSame(InstallmentStatus::Pending, $installment->fresh()->status);
    }

    public function test_an_installment_past_its_grace_period_is_marked_overdue(): void
    {
        $company = Company::factory()->create();
        CompanySetting::factory()->for($company)->create(['grace_period_days' => 3]);
        $installment = $this->installment($company, Carbon::today()->subDays(4)->toDateString());

        $marked = app(MarkOverdueInstallmentsAction::class)->handle();

        $this->assertSame(1, $marked);
        $this->assertSame(InstallmentStatus::Overdue, $installment->fresh()->status);
    }

    public function test_a_company_with_no_settings_row_gets_the_default_three_day_grace_period(): void
    {
        $company = Company::factory()->create(); // no CompanySetting row at all
        $withinGrace = $this->installment($company, Carbon::today()->subDays(2)->toDateString());
        $pastGrace = $this->installment($company, Carbon::today()->subDays(4)->toDateString(), [
            'installment_number' => 2,
        ]);

        app(MarkOverdueInstallmentsAction::class)->handle();

        $this->assertSame(InstallmentStatus::Pending, $withinGrace->fresh()->status);
        $this->assertSame(InstallmentStatus::Overdue, $pastGrace->fresh()->status);
    }

    public function test_penalty_is_charged_as_a_percentage_of_the_outstanding_amount(): void
    {
        $company = Company::factory()->create();
        CompanySetting::factory()->for($company)->create(['grace_period_days' => 0, 'penalty_rate_percentage' => '10.00']);
        $installment = $this->installment($company, Carbon::today()->subDay()->toDateString(), [
            'emi_amount' => '1000.00',
        ]);

        app(MarkOverdueInstallmentsAction::class)->handle();

        $this->assertSame('100.00', $installment->fresh()->penalty_amount);
    }

    public function test_penalty_is_a_percentage_of_only_the_still_unpaid_portion(): void
    {
        $company = Company::factory()->create();
        CompanySetting::factory()->for($company)->create(['grace_period_days' => 0, 'penalty_rate_percentage' => '10.00']);
        $installment = $this->installment($company, Carbon::today()->subDay()->toDateString(), [
            'emi_amount' => '1000.00',
            'paid_interest' => '100.00',
            'paid_principal' => '400.00',
            'status' => InstallmentStatus::PartiallyPaid,
        ]);

        app(MarkOverdueInstallmentsAction::class)->handle();

        // 1000 - 500 already paid = 500 outstanding; 10% of that = 50.
        $this->assertSame('50.00', $installment->fresh()->penalty_amount);
    }

    public function test_a_company_with_no_penalty_rate_configured_charges_no_penalty(): void
    {
        $company = Company::factory()->create();
        CompanySetting::factory()->for($company)->create(['grace_period_days' => 0, 'penalty_rate_percentage' => null]);
        $installment = $this->installment($company, Carbon::today()->subDay()->toDateString());

        app(MarkOverdueInstallmentsAction::class)->handle();

        $fresh = $installment->fresh();
        $this->assertSame(InstallmentStatus::Overdue, $fresh->status);
        $this->assertSame('0.00', $fresh->penalty_amount);
    }

    public function test_running_it_twice_does_not_recharge_an_already_penalized_installment(): void
    {
        $company = Company::factory()->create();
        CompanySetting::factory()->for($company)->create(['grace_period_days' => 0, 'penalty_rate_percentage' => '10.00']);
        $installment = $this->installment($company, Carbon::today()->subDay()->toDateString(), ['emi_amount' => '1000.00']);

        app(MarkOverdueInstallmentsAction::class)->handle();
        $this->assertSame('100.00', $installment->fresh()->penalty_amount);

        // A partial payment can flip status back to PartiallyPaid without
        // erasing the already-charged penalty_amount (see RecordPaymentAction).
        $installment->fresh()->update(['status' => InstallmentStatus::PartiallyPaid]);

        app(MarkOverdueInstallmentsAction::class)->handle();

        $this->assertSame('100.00', $installment->fresh()->penalty_amount);
    }

    public function test_a_fully_paid_installment_is_never_marked_overdue(): void
    {
        $company = Company::factory()->create();
        CompanySetting::factory()->for($company)->create(['grace_period_days' => 0]);
        $installment = $this->installment($company, Carbon::today()->subDays(10)->toDateString(), [
            'status' => InstallmentStatus::Paid,
        ]);

        app(MarkOverdueInstallmentsAction::class)->handle();

        $this->assertSame(InstallmentStatus::Paid, $installment->fresh()->status);
    }

    public function test_different_companies_grace_periods_are_respected_independently(): void
    {
        $strictCompany = Company::factory()->create();
        CompanySetting::factory()->for($strictCompany)->create(['grace_period_days' => 0]);
        $strictInstallment = $this->installment($strictCompany, Carbon::today()->subDay()->toDateString());

        $lenientCompany = Company::factory()->create();
        CompanySetting::factory()->for($lenientCompany)->create(['grace_period_days' => 10]);
        $lenientInstallment = $this->installment($lenientCompany, Carbon::today()->subDay()->toDateString(), [
            'installment_number' => 2,
        ]);

        app(MarkOverdueInstallmentsAction::class)->handle();

        $this->assertSame(InstallmentStatus::Overdue, $strictInstallment->fresh()->status);
        $this->assertSame(InstallmentStatus::Pending, $lenientInstallment->fresh()->status);
    }
}
