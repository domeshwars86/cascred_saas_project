<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A separate table from the staff password_reset_tokens, keyed the same
 * way (by email) - Laravel's password broker table is a flat email/token
 * lookup with no notion of which guard/model it belongs to, so sharing
 * one table between the staff 'users' broker and this 'customer_accounts'
 * broker would risk an ambiguous reset if a staff member's email and a
 * customer's email were ever identical. Two brokers, two tables, no
 * shared-namespace risk at all.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('customer_account_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_account_password_reset_tokens');
    }
};
