<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('intern_id')->nullable()->constrained('intern_profiles')->nullOnDelete();
            $table->foreignId('mentor_id')->nullable()->constrained('mentor_profiles')->nullOnDelete();
            $table->string('category', 32)->index(); // LOGBOOK | PROJECT | MILESTONE | EVALUATION | ARCHIVE | INTERN | MENTOR
            $table->string('action', 64);
            $table->string('title', 220);
            $table->text('description')->nullable();
            $table->string('target_tab', 32)->nullable();
            $table->string('target_url', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['category', 'created_at']);
            $table->index(['intern_id', 'created_at']);
            $table->index(['mentor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
