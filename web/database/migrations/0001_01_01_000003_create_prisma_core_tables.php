<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('canonical_name')->unique();
            $table->jsonb('aliases')->nullable();
            $table->string('type', 32)->default('UNIVERSITAS'); // UNIVERSITAS | POLITEKNIK | SMK | SEKOLAH_TINGGI
            $table->timestamps();
        });

        Schema::create('majors', function (Blueprint $table) {
            $table->id();
            $table->string('canonical_name')->unique();
            $table->jsonb('aliases')->nullable();
            $table->string('category', 32)->default('IT'); // IT | STATISTIKA | EKONOMI | SOSIAL | ADMINISTRASI
            $table->timestamps();
        });

        Schema::create('mentor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nip', 32)->unique();
            $table->string('bps_division', 32)->index(); // IPDS | SOSIAL | PRODUKSI | DISTRIBUSI | NERACA | UMUM
            $table->unsignedInteger('max_quota')->default(4);
            $table->jsonb('expertise_tags')->nullable();
            $table->timestamps();
        });

        Schema::create('internship_letters', function (Blueprint $table) {
            $table->id();
            $table->string('letter_number')->index();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->date('letter_date');
            $table->string('file_path');
            $table->text('notes')->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('intern_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nim_nisn', 32)->index();
            $table->foreignId('institution_id')->constrained('institutions')->restrictOnDelete();
            $table->foreignId('major_id')->constrained('majors')->restrictOnDelete();
            $table->foreignId('letter_id')->nullable()->constrained('internship_letters')->nullOnDelete();
            $table->foreignId('mentor_id')->nullable()->constrained('mentor_profiles')->nullOnDelete();
            $table->string('admission_track', 32)->default('KAMPUS_MANDIRI')->index(); // KAMPUS_MANDIRI | MAGANGHUB_KEMNAKER
            $table->longText('photo_path')->nullable(); // data URI, sama seperti users.photo_path
            $table->string('phone', 32)->nullable();
            $table->string('gender', 16)->nullable(); // L | P
            $table->unsignedTinyInteger('semester')->nullable();
            $table->string('address')->nullable();
            $table->text('bio')->nullable();
            $table->date('start_date')->index();
            $table->date('end_date')->index();
            $table->unsignedInteger('duration_days')->default(30);
            $table->string('cv_file_path')->nullable();
            $table->float('ai_match_score')->nullable();
            $table->string('project_title')->nullable();
            $table->text('project_description')->nullable();
            $table->string('project_url_or_file')->nullable();
            $table->string('status', 32)->default('ACTIVE')->index(); // PENDING | ACTIVE | COMPLETED | CANCELLED
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_id')->constrained('intern_profiles')->cascadeOnDelete();
            $table->foreignId('mentor_id')->constrained('mentor_profiles')->cascadeOnDelete();
            $table->string('direction', 32); // MENTOR_TO_INTERN | INTERN_TO_MENTOR
            $table->unsignedTinyInteger('rating_overall'); // 1..10
            $table->jsonb('rubric_scores');
            $table->text('comment_text');
            $table->string('ai_sentiment', 24)->nullable()->index(); // POSITIVE | NEUTRAL | NEGATIVE
            $table->jsonb('ai_keywords')->nullable();
            $table->timestamps();

            $table->unique(['intern_id', 'direction']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('intern_profiles');
        Schema::dropIfExists('internship_letters');
        Schema::dropIfExists('mentor_profiles');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('institutions');
    }
};
