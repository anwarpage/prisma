<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intern_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_id')->constrained('intern_profiles')->cascadeOnDelete();
            $table->string('title');
            $table->string('category', 40)->default('LAINNYA');
            $table->text('description');
            $table->json('tech_stack')->nullable();
            $table->string('repo_url')->nullable();
            $table->string('demo_url')->nullable();
            $table->string('document_path')->nullable();
            $table->string('status', 20)->default('SUBMITTED');
            $table->text('reviewer_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['intern_id', 'status']);
        });

        // Migrasikan proyek lama dari kolom intern_profiles agar tidak ada data yang hilang
        $legacy = DB::table('intern_profiles')
            ->whereNotNull('project_title')
            ->where('project_title', '!=', '')
            ->get(['id', 'project_title', 'project_description', 'project_url_or_file', 'project_approved_at', 'created_at', 'updated_at']);

        foreach ($legacy as $row) {
            DB::table('intern_projects')->insert([
                'intern_id' => $row->id,
                'title' => $row->project_title,
                'category' => 'LAINNYA',
                'description' => $row->project_description ?: '-',
                'repo_url' => $row->project_url_or_file,
                'status' => $row->project_approved_at ? 'APPROVED' : 'SUBMITTED',
                'reviewed_at' => $row->project_approved_at,
                'created_at' => $row->created_at ?? now(),
                'updated_at' => $row->updated_at ?? now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('intern_projects');
    }
};
