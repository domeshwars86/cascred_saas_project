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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('loan_id')->constrained()->restrictOnDelete();
            $table->string('idempotency_key')->nullable();
            $table->decimal('amount', 18, 2);
            $table->decimal('allocated_penalty', 18, 2)->default(0);
            $table->decimal('allocated_interest', 18, 2)->default(0);
            $table->decimal('allocated_principal', 18, 2)->default(0);
            $table->string('method');
            $table->date('paid_at');
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // MySQL/InnoDB allows multiple NULLs in a unique index, so this
            // only rejects a real duplicate replay - callers that never
            // supply a key are unaffected.
            $table->unique(['company_id', 'idempotency_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
