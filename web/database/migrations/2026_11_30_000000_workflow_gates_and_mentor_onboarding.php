<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('is_active');
        });

        Schema::table('mentor_profiles', function (Blueprint $table) {
            $table->string('nip', 32)->nullable()->change();
            $table->string('bps_division', 32)->nullable()->change();
            $table->timestamp('profile_completed_at')->nullable()->after('expertise_tags');
        });

        // Pembimbing yang sudah ada sebelumnya sudah punya NIP dan divisi lengkap
        DB::table('mentor_profiles')->whereNotNull('nip')->update(['profile_completed_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('mentor_profiles', function (Blueprint $table) {
            $table->dropColumn('profile_completed_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
