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
            $table->string('file_path')->nullable()->change();
            $table->string('external_url', 500)->nullable()->after('file_path');
            $table->string('storage_mode', 16)->default('FILE')->after('external_url')->index();
        });

        DB::table('internship_letters')
            ->whereNotNull('file_path')
            ->whereNull('external_url')
            ->update(['storage_mode' => 'FILE']);
    }

    public function down(): void
    {
        Schema::table('internship_letters', function (Blueprint $table) {
            $table->dropIndex(['storage_mode']);
            $table->dropColumn(['external_url', 'storage_mode']);
        });
    }
};
