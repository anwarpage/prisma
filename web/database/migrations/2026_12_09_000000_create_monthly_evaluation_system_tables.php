<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_aspects', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 24)->index(); // GLOBAL | CURRICULUM
            $table->foreignId('mentor_id')->nullable()->constrained('mentor_profiles')->cascadeOnDelete();
            $table->string('name', 160);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['scope', 'mentor_id', 'is_active', 'sort_order'], 'eval_aspects_lookup_idx');
        });

        Schema::create('monthly_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_id')->constrained('intern_profiles')->cascadeOnDelete();
            $table->foreignId('mentor_id')->constrained('mentor_profiles')->cascadeOnDelete();
            $table->unsignedSmallInteger('period_number');
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('score_avg', 3, 2); // 1.00..4.00
            $table->string('grade_summary', 4); // SB | B | C | K
            $table->text('comment_text');
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->unique(['intern_id', 'period_number']);
            $table->index(['mentor_id', 'submitted_at']);
        });

        Schema::create('monthly_evaluation_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_evaluation_id')->constrained('monthly_evaluations')->cascadeOnDelete();
            $table->foreignId('aspect_id')->nullable()->constrained('evaluation_aspects')->nullOnDelete();
            $table->string('aspect_name_snapshot', 160);
            $table->string('aspect_scope_snapshot', 24); // GLOBAL | CURRICULUM
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('grade', 4); // SB | B | C | K
            $table->unsignedTinyInteger('numeric_score'); // 4 | 3 | 2 | 1
            $table->timestamps();

            $table->index(['monthly_evaluation_id', 'aspect_scope_snapshot', 'sort_order'], 'eval_scores_order_idx');
        });

        Schema::create('mentor_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_id')->unique()->constrained('intern_profiles')->cascadeOnDelete();
            $table->foreignId('mentor_id')->constrained('mentor_profiles')->cascadeOnDelete();
            $table->jsonb('scores');
            $table->decimal('score_avg', 3, 2);
            $table->string('grade_summary', 4);
            $table->text('comment_text');
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->index(['mentor_id', 'submitted_at']);
        });

        Schema::dropIfExists('reviews');
    }

    public function down(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_id')->constrained('intern_profiles')->cascadeOnDelete();
            $table->foreignId('mentor_id')->constrained('mentor_profiles')->cascadeOnDelete();
            $table->string('direction', 32);
            $table->unsignedTinyInteger('score_overall');
            $table->jsonb('rubric_scores');
            $table->text('comment_text');
            $table->string('ai_sentiment', 24)->nullable()->index();
            $table->jsonb('ai_keywords')->nullable();
            $table->timestamps();

            $table->unique(['intern_id', 'direction']);
        });

        Schema::dropIfExists('mentor_feedbacks');
        Schema::dropIfExists('monthly_evaluation_scores');
        Schema::dropIfExists('monthly_evaluations');
        Schema::dropIfExists('evaluation_aspects');
    }
};
