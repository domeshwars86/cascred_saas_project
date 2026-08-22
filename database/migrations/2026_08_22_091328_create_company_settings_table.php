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
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            // One row per Company - unique() rather than a company_settings_id
            // FK on Company keeps Company itself free of settings-domain
            // knowledge, same reasoning KycDetail's unique customer_id has.
            $table->foreignId('company_id')->unique()->constrained()->restrictOnDelete();
            // All nullable: an unset default/bound simply means "no default
            // to pre-fill" / "no bound to enforce" at the point of use
            // (loan creation), not zero.
            $table->decimal('default_interest_rate', 5, 2)->nullable();
            $table->unsignedSmallInteger('default_tenure_months')->nullable();
            $table->decimal('min_loan_amount', 18, 2)->nullable();
            $table->decimal('max_loan_amount', 18, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
