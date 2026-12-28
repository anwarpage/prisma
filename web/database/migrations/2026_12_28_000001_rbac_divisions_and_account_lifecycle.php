<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('slug', 120)->unique();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_mentor_active')->default(false)->after('is_active')->index();
            $table->timestamp('last_login_at')->nullable()->after('activities_read_before');
            $table->timestamp('deactivated_at')->nullable()->after('last_login_at');
            $table->foreignId('deactivated_by')->nullable()->after('deactivated_at')->constrained('users')->nullOnDelete();
            $table->string('deactivation_reason', 255)->nullable()->after('deactivated_by');
        });

        // Seluruh akun MENTOR eksisting otomatis aktif sebagai pembimbing
        DB::table('users')->where('role', 'MENTOR')->update(['is_mentor_active' => true]);

        Schema::table('mentor_profiles', function (Blueprint $table) {
            $table->foreignId('division_id')->nullable()->after('nip')->constrained('divisions')->nullOnDelete();
            $table->string('bps_division', 120)->nullable()->change();
        });

        // Seed divisi awal & petakan data mentor_profiles.bps_division yang sudah ada
        $defaults = [
            ['name' => 'Umum & Administrasi', 'code' => 'UMUM', 'description' => 'Administrasi perkantoran, kepegawaian, kearsipan, dan layanan umum', 'sort_order' => 1],
            ['name' => 'IPDS', 'code' => 'IPDS', 'description' => 'Integrasi Pengolahan dan Diseminasi Statistik / TI', 'sort_order' => 2],
            ['name' => 'Statistik Sosial', 'code' => 'SOSIAL', 'description' => 'Statistik kependudukan, kesejahteraan rakyat, dan ketahanan sosial', 'sort_order' => 3],
            ['name' => 'Statistik Produksi', 'code' => 'PRODUKSI', 'description' => 'Statistik pertanian, industri, pertambangan, dan konstruksi', 'sort_order' => 4],
            ['name' => 'Statistik Distribusi', 'code' => 'DISTRIBUSI', 'description' => 'Statistik harga, keuangan, perdagangan, dan jasa', 'sort_order' => 5],
            ['name' => 'Neraca Wilayah & Analisis', 'code' => 'NERACA', 'description' => 'Neraca produksi, konsumsi, dan analisis statistik wilayah', 'sort_order' => 6],
        ];

        $now = now();
        $codeToId = [];
        foreach ($defaults as $item) {
            $id = DB::table('divisions')->insertGetId([
                'name' => $item['name'],
                'slug' => Str::slug($item['name']),
                'description' => $item['description'],
                'is_active' => true,
                'sort_order' => $item['sort_order'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $codeToId[$item['code']] = ['id' => $id, 'name' => $item['name']];
        }

        $existingMentors = DB::table('mentor_profiles')->whereNotNull('bps_division')->get(['id', 'bps_division']);
        foreach ($existingMentors as $mp) {
            $raw = trim((string) $mp->bps_division);
            if ($raw === '') {
                continue;
            }
            $upper = mb_strtoupper($raw);
            if (isset($codeToId[$upper])) {
                DB::table('mentor_profiles')->where('id', $mp->id)->update([
                    'division_id' => $codeToId[$upper]['id'],
                    'bps_division' => $codeToId[$upper]['name'],
                ]);

                continue;
            }

            $existingDiv = DB::table('divisions')->whereRaw('LOWER(name) = ?', [mb_strtolower($raw)])->first();
            $divId = $existingDiv?->id ?? DB::table('divisions')->insertGetId([
                'name' => $raw,
                'slug' => Str::slug($raw) ?: ('divisi-'.$mp->id),
                'description' => null,
                'is_active' => true,
                'sort_order' => 99,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('mentor_profiles')->where('id', $mp->id)->update([
                'division_id' => $divId,
            ]);
        }

        Schema::create('governance_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('actor_snapshot')->nullable();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('target_snapshot')->nullable();
            $table->string('action', 64)->index();
            $table->text('reason')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('governance_audit_logs');

        Schema::table('mentor_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('division_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deactivated_by');
            $table->dropColumn(['is_mentor_active', 'last_login_at', 'deactivated_at', 'deactivation_reason']);
        });

        Schema::dropIfExists('divisions');
    }
};
