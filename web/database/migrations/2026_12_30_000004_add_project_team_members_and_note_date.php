<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intern_project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('intern_projects')->cascadeOnDelete();
            $table->foreignId('intern_id')->constrained('intern_profiles')->cascadeOnDelete();
            $table->string('role_name', 80)->nullable();
            $table->boolean('is_lead')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();

            $table->unique(['project_id', 'intern_id']);
            $table->index(['intern_id', 'project_id']);
        });

        Schema::table('project_milestones', function (Blueprint $table) {
            $table->date('note_date')->nullable()->after('description')->index();
        });

        // Backfill anggota proyek lama (owner -> anggota lead)
        $now = now();
        $existingProjects = DB::table('intern_projects')->select(['id', 'intern_id', 'created_at', 'updated_at'])->get();
        foreach ($existingProjects as $proj) {
            if (! $proj->intern_id) {
                continue;
            }
            DB::table('intern_project_members')->insertOrIgnore([
                'project_id' => $proj->id,
                'intern_id' => $proj->intern_id,
                'role_name' => null,
                'is_lead' => true,
                'sort_order' => 1,
                'created_at' => $proj->created_at ?? $now,
                'updated_at' => $proj->updated_at ?? $now,
            ]);
        }

        // Backfill note_date catatan diskusi dari target_date atau created_at
        DB::table('project_milestones')
            ->whereNull('note_date')
            ->update([
                'note_date' => DB::raw('COALESCE(target_date, CAST(created_at AS DATE))'),
            ]);
    }

    public function down(): void
    {
        Schema::table('project_milestones', function (Blueprint $table) {
            $table->dropColumn('note_date');
        });

        Schema::dropIfExists('intern_project_members');
    }
};
