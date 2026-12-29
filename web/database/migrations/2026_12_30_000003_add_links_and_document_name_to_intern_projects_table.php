<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('intern_projects', function (Blueprint $table) {
            $table->json('links')->nullable()->after('tech_stack');
            $table->string('document_name', 255)->nullable()->after('document_path');
        });

        // Migrasi otomatis repo_url & demo_url lama ke kolom links JSON agar nol data hilang
        DB::table('intern_projects')
            ->select(['id', 'repo_url', 'demo_url'])
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $links = [];
                    if (! empty($row->repo_url)) {
                        $links[] = ['label' => 'GitHub / Repositori', 'url' => $row->repo_url];
                    }
                    if (! empty($row->demo_url)) {
                        $links[] = ['label' => 'Demo / Presentasi', 'url' => $row->demo_url];
                    }
                    if ($links !== []) {
                        DB::table('intern_projects')
                            ->where('id', $row->id)
                            ->update(['links' => json_encode($links, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('intern_projects', function (Blueprint $table) {
            $table->dropColumn(['links', 'document_name']);
        });
    }
};
