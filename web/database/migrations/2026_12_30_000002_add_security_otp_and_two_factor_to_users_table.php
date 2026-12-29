<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('pending_email')->nullable()->after('email');
            $table->string('email_otp_hash')->nullable()->after('pending_email');
            $table->timestamp('email_otp_expires_at')->nullable()->after('email_otp_hash');
            $table->unsignedSmallInteger('email_otp_attempts')->default(0)->after('email_otp_expires_at');
            $table->timestamp('email_otp_sent_at')->nullable()->after('email_otp_attempts');

            $table->text('two_factor_secret')->nullable()->after('password');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'pending_email',
                'email_otp_hash',
                'email_otp_expires_at',
                'email_otp_attempts',
                'email_otp_sent_at',
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
            ]);
        });
    }
};
