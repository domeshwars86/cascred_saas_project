<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            // A real default (not nullable) - per
            // docs/domains/loan-emi-calculation.md #8, a company that never
            // configures this should still get a sane 3-day buffer rather
            // than an installment becoming overdue (and penalized) the
            // instant its due date passes.
            $table->unsignedTinyInteger('grace_period_days')->default(3)->after('max_loan_amount');
            // Nullable and opt-in, unlike grace_period_days: there is no
            // universally "safe" default penalty percentage to silently
            // charge a company's borrowers (§9) - null means no penalty is
            // applied at all until a company explicitly sets one.
            $table->decimal('penalty_rate_percentage', 5, 2)->nullable()->after('grace_period_days');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn(['grace_period_days', 'penalty_rate_percentage']);
        });
    }
};
