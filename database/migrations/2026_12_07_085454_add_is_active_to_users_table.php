<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds a dedicated account lifecycle state to the `users` table so that
     * "account deactivated by an admin" is no longer conflated with
     * "email not verified". Before this migration the only signal available was
     * a null `email_verified_at`, which has three indistinguishable causes:
     *
     * 1. the user never verified their email,
     * 2. the user changed their email address (verification reset),
     * 3. an admin deactivated the account (legacy behaviour).
     *
     * Because those causes cannot be told apart from the existing data, this
     * migration deliberately does NOT attempt to auto-detect previously
     * deactivated users. Every existing row is treated as active (`is_active`
     * defaults to `true`). Admins have to deactivate accounts again explicitly.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('verification_notes');
                $table->index('is_active');
            });
        }

        if (! Schema::hasColumn('users', 'deactivated_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('deactivated_at')->nullable()->after('is_active');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'deactivated_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('deactivated_at');
            });
        }

        if (Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('users_is_active_index');
                $table->dropColumn('is_active');
            });
        }
    }
};
