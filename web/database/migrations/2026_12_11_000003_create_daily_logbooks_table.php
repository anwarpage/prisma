<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_logbooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_id')->constrained('intern_profiles')->cascadeOnDelete();
            $table->date('log_date')->index();
            $table->string('attendance_status', 20)->default('HADIR')->index(); // HADIR | DINAS_LUAR | IZIN | SAKIT
            $table->string('check_in_time', 5)->nullable();
            $table->string('check_out_time', 5)->nullable();
            $table->string('activity_title', 180);
            $table->text('activity_description');
            $table->string('output_result', 255)->nullable();
            $table->string('approval_status', 20)->default('PENDING')->index(); // PENDING | APPROVED | REVISION
            $table->text('mentor_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['intern_id', 'log_date']);
            $table->index(['intern_id', 'approval_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_logbooks');
    }
};
