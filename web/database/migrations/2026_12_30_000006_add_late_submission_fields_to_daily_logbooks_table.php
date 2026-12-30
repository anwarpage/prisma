<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_logbooks', function (Blueprint $table) {
            $table->boolean('is_late_submission')->default(false)->after('photo_path');
            $table->unsignedSmallInteger('late_days')->default(0)->after('is_late_submission');
            $table->text('late_reason')->nullable()->after('late_days');
            $table->boolean('requires_manual_review')->default(false)->after('late_reason')->index();
        });
    }

    public function down(): void
    {
        Schema::table('daily_logbooks', function (Blueprint $table) {
            $table->dropColumn([
                'is_late_submission',
                'late_days',
                'late_reason',
                'requires_manual_review',
            ]);
        });
    }
};
