<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('internship_letters', function (Blueprint $table) {
            $table->string('type', 16)->default('PENGAJUAN')->index(); // PENGAJUAN | PENERIMAAN
        });

        // Satu peserta bisa punya surat pengajuan + penerimaan; satu surat bisa mencakup banyak peserta
        Schema::create('intern_letter', function (Blueprint $table) {
            $table->foreignId('intern_profile_id')->constrained('intern_profiles')->cascadeOnDelete();
            $table->foreignId('internship_letter_id')->constrained('internship_letters')->cascadeOnDelete();
            $table->primary(['intern_profile_id', 'internship_letter_id']);
        });

        DB::statement('INSERT INTO intern_letter (intern_profile_id, internship_letter_id) SELECT id, letter_id FROM intern_profiles WHERE letter_id IS NOT NULL');

        Schema::table('intern_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('letter_id');
            $table->boolean('has_project')->default(true); // MagangHub & sebagian jurusan tidak punya proyek akhir
        });

        DB::table('intern_profiles')->where('admission_track', 'MAGANGHUB_KEMNAKER')->update(['has_project' => false]);

        Schema::table('reviews', function (Blueprint $table) {
            $table->renameColumn('rating_overall', 'score_overall');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->renameColumn('score_overall', 'rating_overall');
        });

        Schema::table('intern_profiles', function (Blueprint $table) {
            $table->dropColumn('has_project');
            $table->foreignId('letter_id')->nullable()->constrained('internship_letters')->nullOnDelete();
        });

        // Kolom lama hanya muat satu surat per peserta: ambil yang id-nya terkecil
        DB::statement('UPDATE intern_profiles SET letter_id = (SELECT MIN(internship_letter_id) FROM intern_letter WHERE intern_profile_id = intern_profiles.id)');

        Schema::dropIfExists('intern_letter');

        Schema::table('internship_letters', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
