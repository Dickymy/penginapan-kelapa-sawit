<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 64)->index();
            $table->string('mailable_class', 191);
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('to_email', 191)->index();
            $table->string('subject', 255)->nullable();
            $table->string('dedupe_key', 191)->unique();
            $table->string('status', 24)->default('queued')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['booking_id', 'type']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('payment_reminder_email_sent_at')
                ->nullable()
                ->after('confirmation_email_sent_at');
            $table->timestamp('email_unsubscribed_at')
                ->nullable()
                ->after('cancellation_email_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'payment_reminder_email_sent_at',
                'email_unsubscribed_at',
            ]);
        });

        Schema::dropIfExists('email_logs');
    }
};
