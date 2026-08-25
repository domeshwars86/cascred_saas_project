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
        Schema::table('emi_installments', function (Blueprint $table) {
            // The total penalty charged against this installment - computed
            // ONCE by MarkOverdueInstallmentsAction the first time it's
            // detected overdue (per docs/domains/loan-emi-calculation.md #9:
            // "charged once when it becomes overdue", not accruing daily).
            // paid_penalty (already on this table) tracks how much of it
            // has actually been collected; penalty_amount - paid_penalty is
            // what RecordPaymentAction still owes against.
            $table->decimal('penalty_amount', 18, 2)->default(0)->after('paid_principal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('emi_installments', function (Blueprint $table) {
            $table->dropColumn('penalty_amount');
        });
    }
};
