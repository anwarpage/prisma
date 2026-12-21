<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('activities_read_before')->nullable()->after('font_scale');
        });

        Schema::create('activity_log_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('activity_log_id')->constrained('activity_logs')->cascadeOnDelete();
            $table->boolean('is_read')->default(true);
            $table->timestamp('read_at')->nullable();

            $table->unique(['user_id', 'activity_log_id']);
            $table->index(['user_id', 'is_read']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_log_reads');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('activities_read_before');
        });
    }
};
