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
            // Tracked separately (not one combined paid_amount) so a
            // second partial payment on the same installment correctly
            // resumes the confirmed penalty -> interest -> principal
            // allocation order from wherever the first payment left off,
            // rather than losing which component was already covered.
            $table->decimal('paid_penalty', 18, 2)->default(0)->after('outstanding_principal_after');
            $table->decimal('paid_interest', 18, 2)->default(0)->after('paid_penalty');
            $table->decimal('paid_principal', 18, 2)->default(0)->after('paid_interest');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('emi_installments', function (Blueprint $table) {
            $table->dropColumn(['paid_penalty', 'paid_interest', 'paid_principal']);
        });
    }
};
