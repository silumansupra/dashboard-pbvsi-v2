<?php

namespace App\Console\Commands;

use App\Models\Edisi;
use App\Models\SertifikatTemplate;
use App\Models\SertifikatTerbit;
use App\Models\Turnamen;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

class MigrateCertificates extends Command
{
    protected $signature = 'pbvsi:migrate-certificates {--fresh : Reset sertifikat_terbit dan sertifikat_template sebelum migrasi} {--source=all : all|dash|u19}';
    protected $description = 'Migrasi & UPSERT template dan data sertifikat dari database lama (u8873761_dashpbvsi & u8873761_kejurnasu19) ke db_pbvsi_v2';

    protected array $dashTournamentSlugMap = [
        4 => 'kejurnas-u19-2022',
        5 => 'kejurnas-u17-2022',
        6 => 'kejurnas-u19-2023',
        7 => 'kejurnas-u17-2023',
        8 => 'sirkuit-nasional-voli-pantai-2023',
        9 => 'kejurnas-u17-2024',
        10 => 'sertifikat-lo-2024',
        13 => 'kejurnas-u19-2024',
        14 => 'kejurnas-u16-2025',
        17 => 'sertifikat-lo-2025',
        18 => 'kejurnas-u18-2026',
    ];

    public function handle(): int
    {
        $this->info('=== PBVSI CERTIFICATE MIGRATION & UPSERT ===');

        if ($this->option('fresh')) {
            $this->warn('Mode --fresh: membersihkan sertifikat_terbit & sertifikat_template...');
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            SertifikatTerbit::truncate();
            SertifikatTemplate::truncate();
            DB::table('sys_migration_maps')->whereIn('target_table', ['sertifikat_terbit', 'sertifikat_template'])->delete();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        try {
            $dashPdo = new PDO(
                'mysql:host=46.17.173.47;dbname=u8873761_dashpbvsi;charset=utf8mb4',
                'u8873761_silumansupra',
                'Bismill4h123,',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 30]
            );
        } catch (\Throwable $e) {
            $this->error('Gagal terhubung ke database dashpbvsi: ' . $e->getMessage());
            return 1;
        }

        // 1. Pastikan edisi (termasuk LO 2024 & LO 2025) tersedia & aktif di direktori publik
        $edisiMap = $this->ensureEditions($dashPdo);

        // 2. Migrasi / UPSERT Template Lama + Seed Template Default Multi-Peran
        $templateByEdisi = $this->migrateTemplates($dashPdo, $edisiMap);
        $this->seedUniversalTemplates();

        // 3. Cache Provinsi & Peserta Tim untuk pencocokan cepat
        $provinsiMap = [];
        foreach ($dashPdo->query('SELECT id_propinsi, propinsi FROM tm_propinsi') as $p) {
            $provinsiMap[$p['id_propinsi']] = $p['propinsi'];
        }

        $timMap = DB::table('sys_migration_maps')
            ->where('source_database', 'dev_dashpbvsi')
            ->where('source_table', 'tb_tim')
            ->where('target_table', 'trn_peserta_tim')
            ->pluck('target_id', 'source_id')
            ->toArray();

        $source = $this->option('source');

        // 4. Migrasi & UPSERT Sertifikat dari u8873761_dashpbvsi
        if (in_array($source, ['all', 'dash'])) {
            $countDash = $this->migrateDashCertificates($dashPdo, $edisiMap, $templateByEdisi, $provinsiMap, $timMap);
            $this->info("Sertifikat u8873761_dashpbvsi diproses (UPSERT): {$countDash}");
        }

        // 5. Migrasi & UPSERT Sertifikat dari u8873761_kejurnasu19 (koneksi dibuka lazy agar tidak timeout)
        if (in_array($source, ['all', 'u19'])) {
            $u19Pdo = new PDO(
                'mysql:host=46.17.173.47;dbname=u8873761_kejurnasu19;charset=utf8mb4',
                'u8873761_kejurnasu19',
                'Bismill4h123,',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 30]
            );
            $countU19 = $this->migrateU19Certificates($u19Pdo, $edisiMap, $templateByEdisi, $provinsiMap);
            $this->info("Sertifikat u8873761_kejurnasu19 diproses (UPSERT): {$countU19}");
        }

        $this->info('=== SELESAI ===');
        $this->table(['Tabel', 'Total'], [
            ['sertifikat_template', SertifikatTemplate::count()],
            ['sertifikat_terbit', SertifikatTerbit::count()],
        ]);

        return 0;
    }

    protected function ensureEditions(PDO $dashPdo): array
    {
        $edisiMap = [];

        // Pastikan master turnamen untuk Liaison Officer ada
        $loMaster = Turnamen::firstOrCreate(
            ['slug' => 'liaison-officer'],
            [
                'nama_turnamen' => 'Liaison Officer (LO) PBVSI',
                'kategori' => 'OPEN',
                'kelompok_umur' => 'OPEN',
                'jenis_lapangan' => 'INDOOR',
                'deskripsi' => 'Sertifikat Panitia & Liaison Officer Event Resmi PBVSI',
                'is_active' => true,
            ]
        );

        $legacyTurnamens = [];
        foreach ($dashPdo->query('SELECT * FROM tb_turnamen') as $row) {
            $legacyTurnamens[(int) $row['id_turnamen']] = $row;
        }

        foreach ($this->dashTournamentSlugMap as $oldId => $slugEdisi) {
            $edisi = Edisi::where('slug_edisi', $slugEdisi)->first();
            $legacyRow = $legacyTurnamens[$oldId] ?? null;

            if (!$edisi && in_array($oldId, [10, 17])) {
                $tahun = $oldId === 10 ? 2024 : 2025;
                $edisi = Edisi::create([
                    'turnamen_id' => $loMaster->id,
                    'tahun' => $tahun,
                    'slug_edisi' => $slugEdisi,
                    'nama_edisi' => 'Liaison Officer Kejurnas PBVSI ' . $tahun,
                    'status_edisi' => 'FINISHED',
                    'show_sertifikat_publik' => true,
                ]);
            }

            if ($edisi) {
                $logoPath = null;
                if ($legacyRow && !empty($legacyRow['image_logo'])) {
                    $logoPath = 'assets/sertifikat/logo/' . $legacyRow['image_logo'];
                }
                $edisi->update([
                    'show_sertifikat_publik' => true,
                    'logo_sertifikat_path' => $logoPath ?: $edisi->logo_sertifikat_path,
                ]);
                $edisiMap[$oldId] = $edisi->id;
            }
        }

        // Kejurnas U-19 2025 dari db_kejurnasu19 (old id = 1 -> slug kejurnas-u19-2025)
        $u19Edisi = Edisi::where('slug_edisi', 'kejurnas-u19-2025')->first();
        if ($u19Edisi) {
            $logoPath = isset($legacyTurnamens[16]) && !empty($legacyTurnamens[16]['image_logo'])
                ? 'assets/sertifikat/logo/' . $legacyTurnamens[16]['image_logo']
                : 'assets/sertifikat/logo/logo_kejurnas_u19_2025.jpg';
            $u19Edisi->update([
                'show_sertifikat_publik' => true,
                'logo_sertifikat_path' => $logoPath,
            ]);
            $edisiMap['u19_2025'] = $u19Edisi->id;
        }

        return $edisiMap;
    }

    protected function migrateTemplates(PDO $dashPdo, array $edisiMap): array
    {
        $templateByEdisi = [];

        $turnamens = [];
        foreach ($dashPdo->query('SELECT * FROM tb_turnamen') as $t) {
            $turnamens[(int) $t['id_turnamen']] = $t;
        }

        foreach ($dashPdo->query('SELECT * FROM tb_sertifikat_template') as $row) {
            $oldTurnamenId = (int) $row['id_turnamen'];
            $edisiId = $edisiMap[$oldTurnamenId] ?? null;
            if (!$edisiId) {
                continue;
            }

            $tInfo = $turnamens[$oldTurnamenId] ?? null;
            $fileTpl = trim((string) ($row['file_template'] ?? ''));

            $bladeView = match ($oldTurnamenId) {
                4 => 'sertifikat.templates.kejurnas_u19_2022',
                5 => 'sertifikat.templates.kejurnas_u17_2022',
                6 => 'sertifikat.templates.kejurnas_u19_2023',
                7 => 'sertifikat.templates.kejurnas_u17_2023',
                8 => 'sertifikat.templates.voli_pantai_2023',
                9 => 'sertifikat.templates.kejurnas_u17_2024',
                10 => 'sertifikat.templates.lo_2024',
                13 => 'sertifikat.templates.kejurnas_u19_2024',
                14 => 'sertifikat.templates.kejurnas_u16_2025',
                17 => 'sertifikat.templates.lo_2025',
                18 => 'sertifikat.templates.u18_2026',
                default => ($fileTpl === 'p_sertifikat_template_u192025' ? 'sertifikat.templates.u19_2025' : 'sertifikat.templates.classic'),
            };

            $bgImage = trim((string) ($row['asset_bg_image'] ?? ''));
            if ($oldTurnamenId === 18 && empty($bgImage)) {
                $bgImage = 'bg-sertifikat-kejurnas-u18-2026.jpg';
            }

            $kode = 'LEGACY_TRN_' . $oldTurnamenId;
            $tpl = SertifikatTemplate::updateOrCreate(
                ['kode_template' => $kode],
                [
                    'nama_template' => 'Template ' . ($tInfo['nama_turnamen'] ?? 'Turnamen ' . $oldTurnamenId) . ' ' . ($tInfo['periode'] ?? ''),
                    'tipe_sertifikat' => in_array($oldTurnamenId, [10, 17]) ? 'PENGHARGAAN' : 'KEJURNAS_PESERTA',
                    'edisi_id' => $edisiId,
                    'background_image_path' => $bgImage ?: null,
                    'blade_view' => $bladeView,
                    'orientasi' => 'L',
                    'text_header' => $row['text_header'] ?? null,
                    'text_subheader' => $row['text_subheader'] ?? null,
                    'text_description' => $row['text_description'] ?? null,
                    'text_bottom_1' => $row['text_bottom_1'] ?? null,
                    'text_bottom_2' => $row['text_bottom_2'] ?? null,
                    'asset_logo_kanan' => $tInfo['logo_header'] ?? null,
                    'asset_ttd_kiri' => $row['asset_ttd_kiri'] ?? null,
                    'asset_ttd_kanan' => $row['asset_ttd_kanan'] ?: 'ttd_imam_stempel_new-2.png',
                    'legacy_turnamen_id' => $oldTurnamenId,
                    'is_active' => true,
                ]
            );

            $templateByEdisi[$edisiId] = $tpl->id;
        }

        // Template khusus Kejurnas U-19 2025 (u8873761_kejurnasu19)
        if (isset($edisiMap['u19_2025'])) {
            $tplU19 = SertifikatTemplate::updateOrCreate(
                ['kode_template' => 'LEGACY_U19_2025'],
                [
                    'nama_template' => 'Template Kejurnas U-19 Tahun 2025',
                    'tipe_sertifikat' => 'KEJURNAS_PESERTA',
                    'edisi_id' => $edisiMap['u19_2025'],
                    'background_image_path' => 'bg-sertifikat-kejurnas-u19-2025_new.jpg',
                    'blade_view' => 'sertifikat.templates.u19_2025',
                    'orientasi' => 'L',
                    'asset_ttd_kanan' => 'ttd_imam_stempel_new-2.png',
                    'legacy_turnamen_id' => 16,
                    'is_active' => true,
                ]
            );
            $templateByEdisi[$edisiMap['u19_2025']] = $tplU19->id;
        }

        return $templateByEdisi;
    }

    protected function seedUniversalTemplates(): void
    {
        $defaults = [
            [
                'kode_template' => 'UNIVERSAL_PEMAIN',
                'nama_template' => 'Template Standar Pemain Kejuaraan',
                'tipe_sertifikat' => 'KEJURNAS_PESERTA',
                'text_header' => 'SERTIFIKAT PENGHARGAAN',
                'text_subheader' => 'DIBERIKAN KEPADA',
                'text_description' => 'Atas partisipasi dan dedikasinya sebagai Pemain dalam kejuaraan resmi Persatuan Bolavoli Seluruh Indonesia (PBVSI).',
            ],
            [
                'kode_template' => 'UNIVERSAL_PELATIH',
                'nama_template' => 'Template Sertifikat Pelatih / Lisensi Kepelatihan',
                'tipe_sertifikat' => 'KURSUS_PELATIH',
                'text_header' => 'SERTIFIKAT KEPELATIHAN BOLAVOLI',
                'text_subheader' => 'DIBERIKAN KEPADA',
                'text_description' => 'Atas dedikasi dan kelulusannya dalam program pembinaan & sertifikasi Pelatih Bolavoli PBVSI.',
            ],
            [
                'kode_template' => 'UNIVERSAL_WASIT',
                'nama_template' => 'Template Sertifikat Wasit / Lisensi Perwasitan',
                'tipe_sertifikat' => 'KURSUS_WASIT',
                'text_header' => 'SERTIFIKAT PERWASITAN BOLAVOLI',
                'text_subheader' => 'DIBERIKAN KEPADA',
                'text_description' => 'Atas tugas dan/atau kelulusannya dalam program sertifikasi Wasit Bolavoli PBVSI.',
            ],
            [
                'kode_template' => 'UNIVERSAL_OFFICIAL',
                'nama_template' => 'Template Sertifikat Official & Panitia',
                'tipe_sertifikat' => 'PENGHARGAAN',
                'text_header' => 'PIAGAM PENGHARGAAN',
                'text_subheader' => 'DIBERIKAN KEPADA',
                'text_description' => 'Atas kontribusi, dukungan, dan dedikasinya dalam menyukseskan penyelenggaraan kegiatan resmi PBVSI.',
            ],
        ];

        foreach ($defaults as $item) {
            SertifikatTemplate::updateOrCreate(
                ['kode_template' => $item['kode_template']],
                [
                    'nama_template' => $item['nama_template'],
                    'tipe_sertifikat' => $item['tipe_sertifikat'],
                    'blade_view' => 'sertifikat.templates.universal',
                    'orientasi' => 'L',
                    'text_header' => $item['text_header'],
                    'text_subheader' => $item['text_subheader'],
                    'text_description' => $item['text_description'],
                    'asset_ttd_kanan' => 'ttd_imam_stempel_new-2.png',
                    'is_active' => true,
                ]
            );
        }
    }

    protected function migrateDashCertificates(PDO $dashPdo, array $edisiMap, array $templateByEdisi, array $provinsiMap, array $timMap): int
    {
        $sql = "
            SELECT
                A.id_data, A.id_turnamen, A.id_tim, A.userid,
                A.is_official, A.is_peserta, A.is_panitia, A.flag_status, A.created_at,
                A.j1, A.j2, A.j3, A.j4, A.jh1, A.jh2, A.jh3, A.jh4,
                A.qrcode_data, A.en_number,
                T.nama_tim, T.equipe, T.id_propinsi,
                UI.nama_lengkap,
                U.reg_token
            FROM tb_data_sertifikat A
            LEFT JOIN tb_tim T ON T.id_tim = A.id_tim
            LEFT JOIN tb_user U ON U.userid = A.userid
            LEFT JOIN tb_userinfo UI ON UI.userid = A.userid
            ORDER BY A.id_data ASC
        ";

        $stmt = $dashPdo->query($sql);
        $count = 0;

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $oldTurnamenId = (int) $row['id_turnamen'];
            $edisiId = $edisiMap[$oldTurnamenId] ?? null;
            $templateId = $edisiId ? ($templateByEdisi[$edisiId] ?? null) : null;
            if (!$templateId) {
                continue;
            }

            $nama = trim((string) ($row['nama_lengkap'] ?? ''));
            if ($nama === '') {
                $nama = 'PESERTA #' . $row['id_data'];
            }

            $penerimaTipe = 'PEMAIN';
            $jabatanPeran = 'Pemain';
            if (in_array($oldTurnamenId, [10, 17]) || ($row['is_panitia'] ?? '') == '1') {
                $penerimaTipe = 'PANITIA';
                $jabatanPeran = in_array($oldTurnamenId, [10, 17]) ? 'Liaison Officer' : 'Panitia';
            } elseif (($row['is_official'] ?? '') == '1' && ($row['is_peserta'] ?? '') != '1') {
                $penerimaTipe = 'OFFICIAL';
                $jabatanPeran = 'Official';
            }

            $predikat = match (true) {
                ($row['j1'] ?? '') == '1' => 'JUARA I',
                ($row['j2'] ?? '') == '1' => 'JUARA II',
                ($row['j3'] ?? '') == '1' => 'JUARA III',
                ($row['j4'] ?? '') == '1' => 'JUARA IV',
                default => 'PESERTA',
            };

            $createdAt = !empty($row['created_at']) ? date('Y-m-d', strtotime($row['created_at'])) : now()->toDateString();
            $uuid = $this->deterministicUuid('dashpbvsi:' . $row['id_data']);
            $nomor = 'PBVSI-' . $oldTurnamenId . '-' . str_pad((string) $row['id_data'], 6, '0', STR_PAD_LEFT);

            $cert = SertifikatTerbit::updateOrCreate(
                [
                    'legacy_source' => 'u8873761_dashpbvsi',
                    'legacy_id' => (string) $row['id_data'],
                ],
                [
                    'template_id' => $templateId,
                    'nomor_sertifikat' => $nomor,
                    'uuid_verifikasi' => $uuid,
                    'penerima_tipe' => $penerimaTipe,
                    'edisi_id' => $edisiId,
                    'peserta_tim_id' => $timMap[$row['id_tim']] ?? null,
                    'nama_penerima' => strtoupper($nama),
                    'asal_instansi_tim' => $row['nama_tim'] ?? null,
                    'provinsi_nama' => $provinsiMap[$row['id_propinsi'] ?? ''] ?? null,
                    'equipe' => $row['equipe'] ?? null,
                    'jabatan_peran' => $jabatanPeran,
                    'predikat' => $predikat,
                    'reg_token' => $row['reg_token'] ?? null,
                    'tanggal_terbit' => $createdAt,
                    'qr_code_path' => $row['qrcode_data'] ? 'assets/files/qrcode/' . $row['qrcode_data'] : null,
                    'status_aktif' => ($row['flag_status'] ?? '1') == '1',
                    'legacy_en_number' => $row['en_number'] ?? null,
                    'metadata' => [
                        'old_userid' => $row['userid'],
                        'old_id_tim' => $row['id_tim'],
                        'j1' => $row['j1'],
                        'j2' => $row['j2'],
                        'j3' => $row['j3'],
                        'j4' => $row['j4'],
                    ],
                ]
            );

            $this->recordMap('u8873761_dashpbvsi', (string) $row['id_data'], $cert->id);
            $count++;
        }

        return $count;
    }

    protected function migrateU19Certificates(PDO $u19Pdo, array $edisiMap, array $templateByEdisi, array $provinsiMap): int
    {
        $edisiId = $edisiMap['u19_2025'] ?? null;
        $templateId = $edisiId ? ($templateByEdisi[$edisiId] ?? null) : null;
        if (!$edisiId || !$templateId) {
            return 0;
        }

        $sql = "
            SELECT
                A.id_data, A.id_turnamen, A.id_tim, A.user_id,
                A.is_official, A.is_peserta, A.is_panitia, A.flag_status, A.created_at,
                A.j1, A.j2, A.j3, A.j4,
                A.qrcode_data, A.en_number,
                T.nama_tim, T.equipe, T.id_propinsi,
                UI.full_name AS nama_lengkap,
                U.identity_number AS reg_token
            FROM tb_data_sertifikat A
            LEFT JOIN tb_tim T ON T.id_tim = A.id_tim
            LEFT JOIN tb_user U ON U.user_id = A.user_id
            LEFT JOIN tb_user_profile UI ON UI.user_id = A.user_id
            ORDER BY A.id_data ASC
        ";

        $stmt = $u19Pdo->query($sql);
        $count = 0;

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $nama = trim((string) ($row['nama_lengkap'] ?? ''));
            if ($nama === '') {
                $nama = 'PESERTA U19 #' . $row['id_data'];
            }

            $penerimaTipe = ($row['is_official'] ?? '') == '1' && ($row['is_peserta'] ?? '') != '1' ? 'OFFICIAL' : 'PEMAIN';
            $jabatanPeran = $penerimaTipe === 'OFFICIAL' ? 'Official' : 'Pemain';

            $predikat = match (true) {
                ($row['j1'] ?? '') == '1' => 'JUARA I',
                ($row['j2'] ?? '') == '1' => 'JUARA II',
                ($row['j3'] ?? '') == '1' => 'JUARA III',
                ($row['j4'] ?? '') == '1' => 'JUARA IV',
                default => 'PESERTA',
            };

            $legacyId = 'U192025-' . $row['id_data'];
            $createdAt = !empty($row['created_at']) ? date('Y-m-d', strtotime($row['created_at'])) : '2025-11-30';
            $uuid = $this->deterministicUuid('kejurnasu19:' . $row['id_data']);
            $nomor = 'PBVSI-U192025-' . str_pad((string) $row['id_data'], 6, '0', STR_PAD_LEFT);

            $cert = SertifikatTerbit::updateOrCreate(
                [
                    'legacy_source' => 'u8873761_kejurnasu19',
                    'legacy_id' => $legacyId,
                ],
                [
                    'template_id' => $templateId,
                    'nomor_sertifikat' => $nomor,
                    'uuid_verifikasi' => $uuid,
                    'penerima_tipe' => $penerimaTipe,
                    'edisi_id' => $edisiId,
                    'nama_penerima' => strtoupper($nama),
                    'asal_instansi_tim' => $row['nama_tim'] ?? null,
                    'provinsi_nama' => $provinsiMap[$row['id_propinsi'] ?? ''] ?? null,
                    'equipe' => $row['equipe'] ?? null,
                    'jabatan_peran' => $jabatanPeran,
                    'predikat' => $predikat,
                    'reg_token' => $row['reg_token'] ?? null,
                    'tanggal_terbit' => $createdAt,
                    'qr_code_path' => $row['qrcode_data'] ?: null,
                    'status_aktif' => ($row['flag_status'] ?? '1') == '1',
                    'legacy_en_number' => $row['en_number'] ?? null,
                    'metadata' => [
                        'old_userid' => $row['user_id'],
                        'old_id_tim' => $row['id_tim'],
                        'j1' => $row['j1'],
                        'j2' => $row['j2'],
                        'j3' => $row['j3'],
                        'j4' => $row['j4'],
                    ],
                ]
            );

            $this->recordMap('u8873761_kejurnasu19', $legacyId, $cert->id);
            $count++;
        }

        return $count;
    }

    protected function deterministicUuid(string $seed): string
    {
        $hash = md5($seed);
        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 12, 4),
            substr($hash, 16, 4),
            substr($hash, 20, 12)
        );
    }

    protected function recordMap(string $sourceDb, string $sourceId, int $targetId): void
    {
        DB::table('sys_migration_maps')->updateOrInsert(
            [
                'source_database' => $sourceDb,
                'source_table' => 'tb_data_sertifikat',
                'source_id' => $sourceId,
                'target_table' => 'sertifikat_terbit',
            ],
            [
                'target_id' => $targetId,
                'status' => 'SUCCESS',
                'migrated_at' => now(),
            ]
        );
    }
}
