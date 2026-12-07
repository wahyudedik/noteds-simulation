<?php

use App\Models\EmailVerificationLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit trail for e-mail verification and account status changes.
 *
 * @see EmailVerificationLog
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_verification_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('action', 32);
            $table->string('source', 32)->default('admin_manual');
            $table->string('email', 255)->nullable();
            $table->text('notes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['admin_id', 'created_at']);
            $table->index(['action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_verification_logs');
    }
};
