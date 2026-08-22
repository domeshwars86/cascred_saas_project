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
        Schema::create('kyc_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->unique()->constrained()->restrictOnDelete();
            // text, not string: Laravel's encrypted cast output (base64 +
            // JSON envelope + IV/MAC) is significantly longer than the
            // ~10-12 character plaintext PAN/Aadhaar number it wraps.
            $table->text('pan_number')->nullable();
            $table->text('aadhaar_number')->nullable();
            $table->string('status')->default('pending');
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kyc_details');
    }
};
