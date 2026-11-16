<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Data diri Super Admin & Pembimbing; peserta magang tetap memakai kolom di intern_profiles.
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->longText('photo_path')->nullable(); // data URI, lihat storePhotoAsDataUri
            $table->string('phone', 32)->nullable();
            $table->string('gender', 16)->nullable(); // L | P
            $table->string('address')->nullable();
            $table->text('bio')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['photo_path', 'phone', 'gender', 'address', 'bio']);
        });
    }
};
