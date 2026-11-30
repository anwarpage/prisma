<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Admin hanya mendaftarkan nama + email; data akademik dan periode diisi peserta sendiri lalu diverifikasi.
    public function up(): void
    {
        Schema::table('intern_profiles', function (Blueprint $table) {
            $table->string('nim_nisn', 32)->nullable()->change();
            $table->unsignedBigInteger('institution_id')->nullable()->change();
            $table->unsignedBigInteger('major_id')->nullable()->change();
            $table->date('start_date')->nullable()->change();
            $table->date('end_date')->nullable()->change();
            $table->timestamp('submitted_at')->nullable(); // peserta selesai melengkapi data, menunggu verifikasi
            $table->timestamp('project_approved_at')->nullable();
        });

        // Peserta lama didaftarkan lengkap oleh admin, jadi dianggap sudah mengirim data
        DB::table('intern_profiles')->whereNotNull('nim_nisn')->update(['submitted_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('intern_profiles', function (Blueprint $table) {
            $table->dropColumn(['submitted_at', 'project_approved_at']);
        });
    }
};
