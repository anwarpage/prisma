<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intern_mentor_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_id')->constrained('intern_profiles')->cascadeOnDelete();
            $table->foreignId('mentor_id')->constrained('mentor_profiles')->cascadeOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('unassigned_at')->nullable();
            $table->timestamps();

            $table->index(['mentor_id', 'intern_id']);
            $table->index(['intern_id', 'unassigned_at']);
        });

        // Backfill penugasan pembimbing yang sudah ada agar riwayat langsung sinkron
        $existing = DB::table('intern_profiles')
            ->whereNotNull('mentor_id')
            ->get(['id', 'mentor_id', 'created_at', 'updated_at']);

        foreach ($existing as $row) {
            DB::table('intern_mentor_histories')->insert([
                'intern_id' => $row->id,
                'mentor_id' => $row->mentor_id,
                'assigned_at' => $row->created_at ?? now(),
                'unassigned_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('intern_mentor_histories');
    }
};
