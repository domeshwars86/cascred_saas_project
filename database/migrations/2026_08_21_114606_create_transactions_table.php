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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('loan_id')->constrained()->restrictOnDelete();
            $table->string('type');
            $table->decimal('amount', 18, 2);
            // Polymorphic: the specific record that caused this ledger
            // entry (a Payment for a Repayment, the Loan itself for a
            // Disbursement) - avoids a new nullable FK column on this
            // table for every future transaction type (Fee, WriteOff, ...).
            $table->nullableMorphs('reference');
            $table->timestamp('occurred_at');
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
