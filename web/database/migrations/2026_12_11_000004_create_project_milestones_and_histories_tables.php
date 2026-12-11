<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('intern_projects')->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->date('target_date')->nullable()->index();
            $table->string('status', 20)->default('TODO')->index(); // TODO | IN_PROGRESS | DONE
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['project_id', 'sort_order']);
        });

        Schema::create('project_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('intern_projects')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 32)->index();
            $table->string('title', 200);
            $table->text('note')->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['project_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_histories');
        Schema::dropIfExists('project_milestones');
    }
};
