<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->string('value', 255);
            $table->timestamps();
        });

        DB::table('app_settings')->insert([
            'key' => 'office_quota',
            'value' => '20',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Sederhanakan status peserta yang ada menjadi 2 status murni: ACTIVE dan COMPLETED
        DB::table('intern_profiles')->where('status', 'PENDING')->update(['status' => 'ACTIVE']);
        DB::table('intern_profiles')->where('status', 'CANCELLED')->update(['status' => 'COMPLETED']);
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
    }
};
