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
        Schema::create('backup_logs', function (Blueprint $table) {
            $table->id();
            // 'full' is the only type today (a whole-database mysqldump) -
            // kept as a column rather than assumed, so a future backup
            // strategy (e.g. per-schema, incremental) doesn't need a
            // migration to distinguish itself from historical rows.
            $table->string('type')->default('full');
            $table->string('status')->default('pending');
            $table->string('disk');
            $table->string('disk_path')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            // Free-text context ('console', 'schedule', ...), not a user_id
            // FK - this is a platform-level operation with no authenticated
            // web user in scope, per BackupLog's docblock.
            $table->string('triggered_by')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backup_logs');
    }
};
