<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['gender', 'address', 'bio']);
        });

        Schema::table('mentor_profiles', function (Blueprint $table) {
            $table->string('position', 120)->nullable()->after('bps_division');
            $table->string('last_education', 150)->nullable()->after('position');
        });

        Schema::table('intern_profiles', function (Blueprint $table) {
            $table->dropColumn('bio');
            $table->string('birth_place', 100)->nullable()->after('gender');
            $table->date('birth_date')->nullable()->after('birth_place');
            $table->string('emergency_contact_name', 120)->nullable()->after('address');
            $table->string('emergency_contact_phone', 32)->nullable()->after('emergency_contact_name');
            $table->string('supervisor_name', 120)->nullable()->after('emergency_contact_phone');
            $table->string('supervisor_contact', 120)->nullable()->after('supervisor_name');
        });
    }

    public function down(): void
    {
        Schema::table('intern_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'birth_place',
                'birth_date',
                'emergency_contact_name',
                'emergency_contact_phone',
                'supervisor_name',
                'supervisor_contact',
            ]);
            $table->text('bio')->nullable();
        });

        Schema::table('mentor_profiles', function (Blueprint $table) {
            $table->dropColumn(['position', 'last_education']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('gender', 16)->nullable();
            $table->string('address')->nullable();
            $table->text('bio')->nullable();
        });
    }
};
