<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Perluas trn_edisi untuk direktori sertifikat publik
        Schema::table('trn_edisi', function (Blueprint $table) {
            if (!Schema::hasColumn('trn_edisi', 'show_sertifikat_publik')) {
                $table->boolean('show_sertifikat_publik')->default(false)->after('status_edisi');
            }
            if (!Schema::hasColumn('trn_edisi', 'logo_sertifikat_path')) {
                $table->string('logo_sertifikat_path', 255)->nullable()->after('show_sertifikat_publik');
            }
        });

        // 2. Ubah tipe enum menjadi VARCHAR agar fleksibel untuk multi-peran & multi-template
        DB::statement("ALTER TABLE sertifikat_template MODIFY COLUMN tipe_sertifikat VARCHAR(50) NOT NULL DEFAULT 'KEJURNAS_PESERTA'");
        DB::statement("ALTER TABLE sertifikat_template MODIFY COLUMN background_image_path VARCHAR(255) NULL");

        // Bersihkan kolom parsial jika migrasi sebelumnya gagal di FK
        if (Schema::hasColumn('sertifikat_template', 'edisi_id')) {
            DB::statement("ALTER TABLE sertifikat_template MODIFY COLUMN edisi_id INT NULL");
            DB::statement("ALTER TABLE sertifikat_template MODIFY COLUMN kegiatan_kursus_id INT NULL");
        } else {
            Schema::table('sertifikat_template', function (Blueprint $table) {
                $table->integer('edisi_id')->nullable()->after('tipe_sertifikat');
                $table->integer('kegiatan_kursus_id')->nullable()->after('edisi_id');
                $table->string('blade_view', 150)->default('sertifikat.templates.universal')->after('background_image_path');
                $table->string('orientasi', 10)->default('L')->after('blade_view');
                $table->string('text_header', 255)->nullable()->after('orientasi');
                $table->string('text_subheader', 255)->nullable()->after('text_header');
                $table->text('text_description')->nullable()->after('text_subheader');
                $table->text('text_bottom_1')->nullable()->after('text_description');
                $table->text('text_bottom_2')->nullable()->after('text_bottom_1');
                $table->string('asset_logo_kanan', 255)->nullable()->after('text_bottom_2');
                $table->string('asset_ttd_kiri', 255)->nullable()->after('asset_logo_kanan');
                $table->string('asset_ttd_kanan', 255)->nullable()->after('asset_ttd_kiri');
                $table->integer('legacy_turnamen_id')->nullable()->after('asset_ttd_kanan');
            });
        }

        // Tambah FK jika belum ada
        $fkTemplate = DB::select("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sertifikat_template' AND CONSTRAINT_TYPE = 'FOREIGN KEY'");
        $fkNames = collect($fkTemplate)->pluck('CONSTRAINT_NAME')->toArray();
        Schema::table('sertifikat_template', function (Blueprint $table) use ($fkNames) {
            if (!in_array('sertifikat_template_edisi_id_foreign', $fkNames)) {
                $table->foreign('edisi_id')->references('id')->on('trn_edisi')->onDelete('set null');
            }
            if (!in_array('sertifikat_template_kegiatan_kursus_id_foreign', $fkNames)) {
                $table->foreign('kegiatan_kursus_id')->references('id')->on('kursus_kegiatan')->onDelete('set null');
            }
        });

        // 3. Perluas sertifikat_terbit
        DB::statement("ALTER TABLE sertifikat_terbit MODIFY COLUMN penerima_tipe VARCHAR(50) NOT NULL DEFAULT 'PEMAIN'");

        if (!Schema::hasColumn('sertifikat_terbit', 'peserta_tim_id')) {
            Schema::table('sertifikat_terbit', function (Blueprint $table) {
                $table->integer('peserta_tim_id')->nullable()->after('edisi_id');
                $table->string('asal_instansi_tim', 200)->nullable()->after('nama_penerima');
                $table->string('provinsi_nama', 120)->nullable()->after('asal_instansi_tim');
                $table->string('equipe', 20)->nullable()->after('provinsi_nama');
                $table->string('jabatan_peran', 100)->nullable()->after('equipe');
                $table->string('reg_token', 100)->nullable()->after('predikat');
                $table->string('legacy_source', 50)->nullable()->after('status_aktif');
                $table->string('legacy_id', 64)->nullable()->after('legacy_source');
                $table->text('legacy_en_number')->nullable()->after('legacy_id');
                $table->json('metadata')->nullable()->after('legacy_en_number');

                $table->foreign('peserta_tim_id')->references('id')->on('trn_peserta_tim')->onDelete('set null');
                $table->index(['legacy_source', 'legacy_id'], 'idx_sertifikat_legacy');
                $table->index('penerima_tipe', 'idx_sertifikat_tipe');
                $table->index('nama_penerima', 'idx_sertifikat_nama');
            });
        }
    }

    public function down(): void
    {
        Schema::table('sertifikat_terbit', function (Blueprint $table) {
            $table->dropForeign(['peserta_tim_id']);
            $table->dropIndex('idx_sertifikat_legacy');
            $table->dropIndex('idx_sertifikat_tipe');
            $table->dropIndex('idx_sertifikat_nama');
            $table->dropColumn([
                'peserta_tim_id',
                'asal_instansi_tim',
                'provinsi_nama',
                'equipe',
                'jabatan_peran',
                'reg_token',
                'legacy_source',
                'legacy_id',
                'legacy_en_number',
                'metadata',
            ]);
        });

        Schema::table('sertifikat_template', function (Blueprint $table) {
            $table->dropForeign(['edisi_id']);
            $table->dropForeign(['kegiatan_kursus_id']);
            $table->dropColumn([
                'edisi_id',
                'kegiatan_kursus_id',
                'blade_view',
                'orientasi',
                'text_header',
                'text_subheader',
                'text_description',
                'text_bottom_1',
                'text_bottom_2',
                'asset_logo_kanan',
                'asset_ttd_kiri',
                'asset_ttd_kanan',
                'legacy_turnamen_id',
            ]);
        });

        Schema::table('trn_edisi', function (Blueprint $table) {
            $table->dropColumn(['show_sertifikat_publik', 'logo_sertifikat_path']);
        });
    }
};
