<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('internship_letters', function (Blueprint $table) {
            $table->string('title', 200)->nullable()->after('id');
            $table->string('letter_number', 120)->nullable()->change();
            $table->string('type', 32)->default('PENGAJUAN')->change();
            $table->unsignedBigInteger('institution_id')->nullable()->change();
            $table->date('letter_date')->nullable()->change();
            $table->foreignId('uploaded_by')->nullable()->after('uploaded_at')->constrained('users')->nullOnDelete();
        });

        // Backfill judul dokumen untuk arsip surat lama yang belum memiliki kolom title
        $typeLabels = [
            'PENGAJUAN' => 'Surat Pengantar Magang',
            'PENERIMAAN' => 'Surat Penerimaan Magang',
            'SURAT_PERINTAH' => 'Surat Perintah Magang',
            'SELESAI' => 'Surat Keterangan Selesai',
            'CV_RESUME' => 'Curriculum Vitae',
            'LAINNYA' => 'Dokumen Lainnya',
        ];

        DB::table('internship_letters')
            ->whereNull('title')
            ->orderBy('id')
            ->chunkById(100, function ($rows) use ($typeLabels) {
                foreach ($rows as $row) {
                    $label = $typeLabels[$row->type] ?? 'Dokumen';
                    $title = ! empty($row->letter_number)
                        ? $label.' '.$row->letter_number
                        : $label;

                    DB::table('internship_letters')
                        ->where('id', $row->id)
                        ->update(['title' => mb_substr($title, 0, 200)]);
                }
            });

        // Satukan CV peserta yang sudah ada (intern_profiles.cv_file_path) ke tabel dokumen sebagai Single Source of Truth
        $internsWithCv = DB::table('intern_profiles')
            ->join('users', 'users.id', '=', 'intern_profiles.user_id')
            ->whereNotNull('intern_profiles.cv_file_path')
            ->where('intern_profiles.cv_file_path', '!=', '')
            ->select([
                'intern_profiles.id',
                'intern_profiles.user_id',
                'intern_profiles.institution_id',
                'intern_profiles.cv_file_path',
                'intern_profiles.submitted_at',
                'intern_profiles.created_at',
                'users.name as user_name',
            ])
            ->get();

        foreach ($internsWithCv as $intern) {
            $alreadyLinked = DB::table('intern_letter')
                ->join('internship_letters', 'internship_letters.id', '=', 'intern_letter.internship_letter_id')
                ->where('intern_letter.intern_profile_id', $intern->id)
                ->where('internship_letters.type', 'CV_RESUME')
                ->where('internship_letters.file_path', $intern->cv_file_path)
                ->exists();

            if ($alreadyLinked) {
                continue;
            }

            $timestamp = $intern->submitted_at ?? $intern->created_at ?? now();
            $letterId = DB::table('internship_letters')->insertGetId([
                'title' => mb_substr('CV '.$intern->user_name, 0, 200),
                'letter_number' => null,
                'type' => 'CV_RESUME',
                'institution_id' => $intern->institution_id,
                'letter_date' => Carbon::parse($timestamp)->toDateString(),
                'file_path' => $intern->cv_file_path,
                'external_url' => null,
                'storage_mode' => 'FILE',
                'notes' => 'CV peserta magang',
                'uploaded_at' => $timestamp,
                'uploaded_by' => $intern->user_id,
                'created_at' => $timestamp,
                'updated_at' => now(),
            ]);

            DB::table('intern_letter')->insert([
                'intern_profile_id' => $intern->id,
                'internship_letter_id' => $letterId,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('internship_letters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('uploaded_by');
            $table->dropColumn('title');
            $table->string('type', 16)->default('PENGAJUAN')->change();
        });
    }
};
