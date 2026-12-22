<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('email_reminders_enabled')->default(true)->after('loyalty_balance_cache');
            $table->boolean('email_review_requests_enabled')->default(true)->after('email_reminders_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'email_reminders_enabled',
                'email_review_requests_enabled',
            ]);
        });
    }
};
