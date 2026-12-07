<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kursus_kegiatan', function (Blueprint $table) {
            if (!Schema::hasColumn('kursus_kegiatan', 'nama_kegiatan')) {
                $table->string('nama_kegiatan', 200)->after('id');
            }
            if (!Schema::hasColumn('kursus_kegiatan', 'kategori_bidang')) {
                $table->enum('kategori_bidang', ['INDOOR', 'VOLI_PANTAI'])->default('INDOOR')->after('bidang_kursus');
            }
            if (!Schema::hasColumn('kursus_kegiatan', 'zona_daerah')) {
                $table->string('zona_daerah', 100)->nullable()->after('lokasi_kursus');
            }
            if (!Schema::hasColumn('kursus_kegiatan', 'tanggal_label')) {
                $table->string('tanggal_label', 100)->nullable()->after('tanggal_selesai');
            }
            if (!Schema::hasColumn('kursus_kegiatan', 'narasumber')) {
                $table->json('narasumber')->nullable()->after('keterangan');
            }
            if (!Schema::hasColumn('kursus_kegiatan', 'surat_tugas_status')) {
                $table->string('surat_tugas_status', 100)->nullable()->after('surat_tugas_path');
            }
            if (!Schema::hasColumn('kursus_kegiatan', 'template_id')) {
                $table->unsignedInteger('template_id')->nullable()->after('status_kegiatan');
            }
            if (!Schema::hasColumn('kursus_kegiatan', 'ketua_umum_nama')) {
                $table->string('ketua_umum_nama', 150)->nullable()->after('narasumber');
            }
            if (!Schema::hasColumn('kursus_kegiatan', 'ketua_umum_jabatan')) {
                $table->string('ketua_umum_jabatan', 150)->nullable()->after('ketua_umum_nama');
            }
            if (!Schema::hasColumn('kursus_kegiatan', 'ketua_binpres_nama')) {
                $table->string('ketua_binpres_nama', 150)->nullable()->after('ketua_umum_jabatan');
            }
            if (!Schema::hasColumn('kursus_kegiatan', 'ketua_binpres_jabatan')) {
                $table->string('ketua_binpres_jabatan', 150)->nullable()->after('ketua_binpres_nama');
            }
        });

        Schema::table('kursus_materi', function (Blueprint $table) {
            if (!Schema::hasColumn('kursus_materi', 'jam_pelajaran')) {
                $table->unsignedInteger('jam_pelajaran')->default(0)->after('deskripsi');
            }
        });
        DB::statement("ALTER TABLE kursus_materi MODIFY COLUMN file_path VARCHAR(255) NULL");

        Schema::table('kursus_peserta', function (Blueprint $table) {
            if (!Schema::hasColumn('kursus_peserta', 'activation_token')) {
                $table->string('activation_token', 100)->nullable()->unique()->after('user_id');
            }
            if (!Schema::hasColumn('kursus_peserta', 'wa_sent_at')) {
                $table->timestamp('wa_sent_at')->nullable()->after('activation_token');
            }
            if (!Schema::hasColumn('kursus_peserta', 'claimed_at')) {
                $table->timestamp('claimed_at')->nullable()->after('wa_sent_at');
            }
            if (!Schema::hasColumn('kursus_peserta', 'asal_daerah')) {
                $table->string('asal_daerah', 150)->nullable()->after('claimed_at');
            }
            if (!Schema::hasColumn('kursus_peserta', 'nik_import')) {
                $table->string('nik_import', 32)->nullable()->after('asal_daerah');
            }
            if (!Schema::hasColumn('kursus_peserta', 'no_hp_import')) {
                $table->string('no_hp_import', 32)->nullable()->after('nik_import');
            }
            if (!Schema::hasColumn('kursus_peserta', 'email_import')) {
                $table->string('email_import', 150)->nullable()->after('no_hp_import');
            }
            if (!Schema::hasColumn('kursus_peserta', 'foto_import_path')) {
                $table->string('foto_import_path', 255)->nullable()->after('email_import');
            }
            if (!Schema::hasColumn('kursus_peserta', 'ktp_import_path')) {
                $table->string('ktp_import_path', 255)->nullable()->after('foto_import_path');
            }
            if (!Schema::hasColumn('kursus_peserta', 'sertifikat_daerah')) {
                $table->string('sertifikat_daerah', 20)->nullable()->after('ktp_import_path');
            }
            if (!Schema::hasColumn('kursus_peserta', 'rekomendasi')) {
                $table->string('rekomendasi', 20)->nullable()->after('sertifikat_daerah');
            }
            if (!Schema::hasColumn('kursus_peserta', 'metadata')) {
                $table->json('metadata')->nullable()->after('catatan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kursus_peserta', function (Blueprint $table) {
            $table->dropColumn([
                'activation_token', 'wa_sent_at', 'claimed_at', 'asal_daerah',
                'nik_import', 'no_hp_import', 'email_import', 'foto_import_path',
                'ktp_import_path', 'sertifikat_daerah', 'rekomendasi', 'metadata',
            ]);
        });

        Schema::table('kursus_materi', function (Blueprint $table) {
            $table->dropColumn(['jam_pelajaran']);
        });

        Schema::table('kursus_kegiatan', function (Blueprint $table) {
            $table->dropColumn([
                'nama_kegiatan', 'kategori_bidang', 'zona_daerah', 'tanggal_label',
                'narasumber', 'surat_tugas_status', 'template_id',
                'ketua_umum_nama', 'ketua_umum_jabatan', 'ketua_binpres_nama', 'ketua_binpres_jabatan',
            ]);
        });
    }
};
