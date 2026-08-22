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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Reuses the same "resource.verb" strings as App\Enums\Permission
            // (loan.approve, payment.create, ...) rather than inventing a
            // second, overlapping vocabulary for what is essentially the
            // same event named two ways.
            $table->string('action');
            $table->nullableMorphs('auditable');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            // created_at only - append-only, like Transaction, so there is
            // no updated_at to accidentally suggest a row can change.
            $table->timestamp('created_at')->nullable();
            // nullableMorphs() above already indexes
            // (auditable_type, auditable_id) - no separate index needed.
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
