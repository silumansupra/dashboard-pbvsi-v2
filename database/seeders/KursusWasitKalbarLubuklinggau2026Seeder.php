<?php

namespace Database\Seeders;

use App\Models\KursusKegiatan;
use App\Models\KursusPeserta;
use App\Models\Role;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Wasit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeder upsert peserta:
 * - Kegiatan #4: Wasit Bolavoli Tingkat Nasional - Kalimantan Barat (37 peserta sisa: #9241..#9277)
 *   + perbaikan typo asal_daerah pada kursus_peserta #157 (user #9239 JAMINUDIN).
 * - Kegiatan #1: Wasit Bolavoli Pantai Tingkat Nasional - Lubuklinggau (12 user eksisting + 4 user baru).
 * - Kegiatan #2: Maluku Utara (Asrama Haji) DI-SKIP karena 26/26 peserta sudah ada di DB.
 *
 * Aman & idempotent: menyimpan snapshot sebelum perubahan ke
 * storage/app/seeder_backups/kursus_wasit_kalbar_lubuk_2026_snapshot.json
 * agar dapat di-revert 100% menggunakan KursusWasitKalbarLubuklinggau2026RevertSeeder.
 *
 * Tidak pernah mengubah kolom NIK di core_user_profiles.
 */
class KursusWasitKalbarLubuklinggau2026Seeder extends Seeder
{
    public const SNAPSHOT_PATH = 'app/seeder_backups/kursus_wasit_kalbar_lubuk_2026_snapshot.json';
    public const BATCH_TAG = 'wasit_kalbar_lubuk_2026';

    public function run(): void
    {
        $snapshotFile = storage_path(self::SNAPSHOT_PATH);
        $snapshot = File::exists($snapshotFile)
            ? json_decode((string) File::get($snapshotFile), true)
            : [
                'batch' => self::BATCH_TAG,
                'created_at' => now()->toIso8601String(),
                'updated_users_email' => [],      // [user_id => old_email]
                'updated_wasit_kategori' => [],   // [wasit_id => old_kategori]
                'updated_peserta_fields' => [],   // [peserta_id => [field => old_value]]
                'created_user_ids' => [],
                'created_profile_ids' => [],
                'created_wasit_ids' => [],
                'created_peserta_ids' => [],
            ];

        $kegKalbar = KursusKegiatan::find(4);
        $kegLubuk = KursusKegiatan::find(1);
        $roleWasit = Role::where('name', 'wasit')->first();

        if (!$kegKalbar || !$kegLubuk) {
            throw new \RuntimeException('Kegiatan #4 (Kalbar) atau #1 (Lubuklinggau) tidak ditemukan di kursus_kegiatan.');
        }

        $stats = [
            'kalbar_inserted' => 0,
            'kalbar_fixed_jaminudin' => false,
            'lubuk_updated_existing' => 0,
            'lubuk_created_new' => 0,
        ];

        DB::transaction(function () use ($kegKalbar, $kegLubuk, $roleWasit, &$snapshot, &$stats) {
            // =========================================================================
            // 1. KEGIATAN #4 — KALIMANTAN BARAT (37 peserta sisa + fix JAMINUDIN)
            // =========================================================================
            $jaminudinPeserta = KursusPeserta::where('kegiatan_id', $kegKalbar->id)
                ->where('user_id', 9239)
                ->first();
            if ($jaminudinPeserta && trim((string) $jaminudinPeserta->asal_daerah) === 'ujaminudin@gmail.com') {
                $pid = (string) $jaminudinPeserta->id;
                if (!isset($snapshot['updated_peserta_fields'][$pid])) {
                    $snapshot['updated_peserta_fields'][$pid] = [
                        'asal_daerah' => $jaminudinPeserta->asal_daerah,
                        'email_import' => $jaminudinPeserta->email_import,
                    ];
                }
                $jaminudinPeserta->update([
                    'asal_daerah' => 'KALIMANTAN BARAT',
                    'email_import' => 'ujaminudin@gmail.com',
                ]);
                $stats['kalbar_fixed_jaminudin'] = true;
            }

            $kalbarRows = $this->kalbarRows();
            foreach ($kalbarRows as $row) {
                $user = User::with('profile')->find($row['user_id']);
                if (!$user) {
                    continue;
                }

                $exists = KursusPeserta::where('kegiatan_id', $kegKalbar->id)
                    ->where('user_id', $user->id)
                    ->exists();
                if ($exists) {
                    continue;
                }

                $peserta = KursusPeserta::create([
                    'kegiatan_id' => $kegKalbar->id,
                    'user_id' => $user->id,
                    'activation_token' => Str::random(40),
                    'asal_daerah' => $row['asal_daerah'],
                    'nik_import' => $user->profile?->nik ?: null,
                    'no_hp_import' => $user->phone ?: null,
                    'email_import' => $user->email ?: null,
                    'status_pembayaran' => 'LUNAS',
                    'status_kelulusan' => 'PENDING',
                    'metadata' => [
                        'seeder_batch' => self::BATCH_TAG,
                    ],
                ]);

                $snapshot['created_peserta_ids'][] = $peserta->id;
                $stats['kalbar_inserted']++;
            }

            // =========================================================================
            // 2. KEGIATAN #1 — WASIT BOLAVOLI PANTAI LUBUKLINGGAU (12 eksisting)
            // =========================================================================
            $lubukExisting = $this->lubuklinggauExistingRows();
            foreach ($lubukExisting as $row) {
                $user = User::find($row['user_id']);
                if (!$user) {
                    continue;
                }

                // Update email jika masih placeholder ref...@pbvsi.or.id & email target belum dipakai user lain
                $targetEmail = strtolower(trim($row['email']));
                $emailTaken = User::whereRaw('LOWER(email) = ?', [$targetEmail])
                    ->where('id', '!=', $user->id)
                    ->exists();

                if (!$emailTaken && str_ends_with(strtolower((string) $user->email), '@pbvsi.or.id') && strtolower((string) $user->email) !== $targetEmail) {
                    $uid = (string) $user->id;
                    if (!isset($snapshot['updated_users_email'][$uid])) {
                        $snapshot['updated_users_email'][$uid] = $user->email;
                    }
                    $user->email = $targetEmail;
                    $user->save();
                }

                if ($roleWasit) {
                    $user->roles()->syncWithoutDetaching([$roleWasit->id]);
                }

                $wasit = Wasit::where('user_id', $user->id)->first();
                if ($wasit && $wasit->kategori_wasit !== 'VOLI_PANTAI') {
                    $wid = (string) $wasit->id;
                    if (!isset($snapshot['updated_wasit_kategori'][$wid])) {
                        $snapshot['updated_wasit_kategori'][$wid] = $wasit->kategori_wasit;
                    }
                    $wasit->kategori_wasit = 'VOLI_PANTAI';
                    $wasit->save();
                }

                $exists = KursusPeserta::where('kegiatan_id', $kegLubuk->id)
                    ->where('user_id', $user->id)
                    ->exists();
                if (!$exists) {
                    $peserta = KursusPeserta::create([
                        'kegiatan_id' => $kegLubuk->id,
                        'user_id' => $user->id,
                        'activation_token' => Str::random(40),
                        'asal_daerah' => 'Sumatera Selatan',
                        'no_hp_import' => $user->phone ?: null,
                        'email_import' => $user->email ?: $targetEmail,
                        'status_pembayaran' => 'LUNAS',
                        'status_kelulusan' => 'PENDING',
                        'metadata' => [
                            'seeder_batch' => self::BATCH_TAG,
                        ],
                    ]);
                    $snapshot['created_peserta_ids'][] = $peserta->id;
                    $stats['lubuk_updated_existing']++;
                }
            }

            // =========================================================================
            // 3. KEGIATAN #1 — 4 PESERTA BARU (#3, #10, #15 Devi, #16 Dea)
            // =========================================================================
            $lubukNew = $this->lubuklinggauNewRows();
            foreach ($lubukNew as $row) {
                $email = strtolower(trim($row['email']));
                $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

                if (!$user) {
                    $user = User::create([
                        'uuid' => (string) Str::uuid(),
                        'name' => $row['name'],
                        'username' => $row['username'],
                        'email' => $email,
                        'phone' => null,
                        'password' => Hash::make(Str::random(16)),
                        'is_active' => true,
                    ]);
                    $snapshot['created_user_ids'][] = $user->id;

                    $profile = UserProfile::create([
                        'user_id' => $user->id,
                        'jenis_kelamin' => $row['jenis_kelamin'],
                        'verification_status' => 'PENDING',
                    ]);
                    $snapshot['created_profile_ids'][] = $profile->id;

                    $wasit = Wasit::create([
                        'user_id' => $user->id,
                        'pengprov_id' => $kegLubuk->pengprov_id,
                        'kategori_wasit' => 'VOLI_PANTAI',
                        'tingkat_wasit' => 'Nasional',
                        'status_aktif' => true,
                    ]);
                    $snapshot['created_wasit_ids'][] = $wasit->id;
                }

                if ($roleWasit) {
                    $user->roles()->syncWithoutDetaching([$roleWasit->id]);
                }

                $exists = KursusPeserta::where('kegiatan_id', $kegLubuk->id)
                    ->where('user_id', $user->id)
                    ->exists();
                if (!$exists) {
                    $peserta = KursusPeserta::create([
                        'kegiatan_id' => $kegLubuk->id,
                        'user_id' => $user->id,
                        'activation_token' => Str::random(40),
                        'asal_daerah' => 'Sumatera Selatan',
                        'email_import' => str_ends_with($email, '@pending.pbvsi.or.id') ? null : $email,
                        'status_pembayaran' => 'LUNAS',
                        'status_kelulusan' => 'PENDING',
                        'metadata' => array_merge([
                            'seeder_batch' => self::BATCH_TAG,
                        ], $row['metadata']),
                    ]);
                    $snapshot['created_peserta_ids'][] = $peserta->id;
                    $stats['lubuk_created_new']++;
                }
            }
        });

        // Deduplikasi array ID di snapshot sebelum disimpan
        foreach (['created_user_ids', 'created_profile_ids', 'created_wasit_ids', 'created_peserta_ids'] as $k) {
            $snapshot[$k] = array_values(array_unique($snapshot[$k]));
        }

        File::ensureDirectoryExists(dirname($snapshotFile));
        File::put($snapshotFile, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->command?->info(sprintf(
            '[%s] Selesai. Kalbar inserted: %d | Fix JAMINUDIN: %s | Lubuk eksisting: %d | Lubuk baru: %d | Snapshot: %s',
            self::BATCH_TAG,
            $stats['kalbar_inserted'],
            $stats['kalbar_fixed_jaminudin'] ? 'ya' : 'skip',
            $stats['lubuk_updated_existing'],
            $stats['lubuk_created_new'],
            self::SNAPSHOT_PATH
        ));
    }

    /**
     * 37 peserta Kalbar (#4) yang sudah ada di core_users (#9241..#9277) namun belum masuk kursus_peserta.
     * NIK, phone, dan email diambil langsung dari core_user_profiles & core_users (AMAN).
     */
    protected function kalbarRows(): array
    {
        return [
            ['user_id' => 9241, 'asal_daerah' => 'KALIMANTAN BARAT'], // FRAN SEKELI
            ['user_id' => 9242, 'asal_daerah' => 'KALIMANTAN BARAT'], // RACHMAD
            ['user_id' => 9243, 'asal_daerah' => 'KALIMANTAN BARAT'], // ANDI ARIF WAHYONO
            ['user_id' => 9244, 'asal_daerah' => 'KALIMANTAN BARAT'], // NENGTYAS HERDILA
            ['user_id' => 9245, 'asal_daerah' => 'KALIMANTAN BARAT'], // ENDANG SURYA,S PD
            ['user_id' => 9246, 'asal_daerah' => 'KALIMANTAN BARAT'], // KAMARUDDIN
            ['user_id' => 9247, 'asal_daerah' => 'KALIMANTAN BARAT'], // APRIKARTINO
            ['user_id' => 9248, 'asal_daerah' => 'KALIMANTAN BARAT'], // EKA SAPUTRA
            ['user_id' => 9249, 'asal_daerah' => 'SINTANG KALBAR'], // HENDRIK
            ['user_id' => 9250, 'asal_daerah' => 'KALIMANTAN BARAT'], // TURAHMAN
            ['user_id' => 9251, 'asal_daerah' => 'PENG.PROV KALBAR'], // IMRON ZAINUL HASAN
            ['user_id' => 9252, 'asal_daerah' => 'PEMKAB SEKADAU'], // ANTONIUS LAHONG
            ['user_id' => 9253, 'asal_daerah' => 'KALIMANTAN BARAT'], // MUHAMMAD YOGI HARDIANDI
            ['user_id' => 9254, 'asal_daerah' => 'KALIMANTAN BARAT'], // AHMAD ROZIQIN
            ['user_id' => 9255, 'asal_daerah' => 'KALIMANTAN BARAT'], // LAULA ROIKHATUL JANNAH
            ['user_id' => 9256, 'asal_daerah' => 'KALIMANTAN BARAT'], // BAYU JULIARDI
            ['user_id' => 9257, 'asal_daerah' => 'KABUPATEN SINTANG'], // FAJAR TRIKUNCORO
            ['user_id' => 9258, 'asal_daerah' => 'KALIMANTAN BARAT'], // KRISTOFORUS UMBU PATI
            ['user_id' => 9259, 'asal_daerah' => 'PENGPROV PBVSI KALIMANTAN BARAT'], // STEPHANOVIT DOMOTRIS WETI
            ['user_id' => 9260, 'asal_daerah' => 'SANGGAU'], // UNTUNG MIHARJA
            ['user_id' => 9261, 'asal_daerah' => 'KALIMANTAN TIMUR'], // OKI FIRMANSYAH
            ['user_id' => 9262, 'asal_daerah' => 'KALTIM'], // BEKTI PRABOWO
            ['user_id' => 9263, 'asal_daerah' => 'KALIMANTAN TIMUR'], // MIFTAHUL HUDA
            ['user_id' => 9264, 'asal_daerah' => 'KALIMANTAN TIMUR'], // INDRA
            ['user_id' => 9265, 'asal_daerah' => 'KUKAR'], // EVA SINTIA SOKKIA
            ['user_id' => 9266, 'asal_daerah' => 'KUKAR'], // ARNANDA FAHMI REZA
            ['user_id' => 9267, 'asal_daerah' => 'KALTIM'], // SUPRIONO
            ['user_id' => 9268, 'asal_daerah' => 'KALIMANTAN TIMUR'], // NORMAN MAULANA HARDI,S.PD
            ['user_id' => 9269, 'asal_daerah' => 'KALIMANTAN TIMUR'], // ROISMAN, S.PD
            ['user_id' => 9270, 'asal_daerah' => 'KALIMANTAN TIMUR'], // KEN ELOK ANGGORO WICAKSONO
            ['user_id' => 9271, 'asal_daerah' => 'KALIMANTAN TIMUR'], // ETRI SULASTRI,S.PD,.GR.
            ['user_id' => 9272, 'asal_daerah' => 'PENGPROV KALIMANTAN BARAT ,KABUPATEN SINTANG'], // SATRIA
            ['user_id' => 9273, 'asal_daerah' => 'PENGPROV KALIMANTAN BARAT'], // ANG CHATING NUR KASI
            ['user_id' => 9274, 'asal_daerah' => 'KALIMANTAN BARAT'], // DENI HERMAWA
            ['user_id' => 9275, 'asal_daerah' => 'KALIMANTAN BARAT KABUPATEN SINTANG'], // LENNY AZWANISTI AZTHAR
            ['user_id' => 9276, 'asal_daerah' => 'KALIMANTAN TENGAH'], // MARSALINA,S.PD
            ['user_id' => 9277, 'asal_daerah' => 'KALIMANTAN TIMUR'], // NUR AINI
        ];
    }

    /**
     * 12 peserta Lubuklinggau (#1) yang cocok dengan batch core_users (#9222..#9235).
     */
    protected function lubuklinggauExistingRows(): array
    {
        return [
            ['user_id' => 9222, 'email' => 'adimailan87@gmail.com'],          // ADI MAILAN
            ['user_id' => 9223, 'email' => 'aguswinaryo86@gmail.com'],        // AGUS WINARYO
            ['user_id' => 9224, 'email' => 'herulucky6@gmail.com'],           // HERU TRI UTOMO
            ['user_id' => 9225, 'email' => 'muhammadariyadi1996@gmail.com'],  // M. NUR ARIYADI
            ['user_id' => 9226, 'email' => 'alfaminanda99@gmail.com'],        // ALFA MINANDA
            ['user_id' => 9227, 'email' => 'thomas23069@gmail.com'],          // THOMAS RIANSYAH
            ['user_id' => 9229, 'email' => 'kikirahmatullah07@gmail.com'],    // KIKI RAHMATULLAH
            ['user_id' => 9230, 'email' => 'ekojun90@gmail.com'],             // EKO JUNAIDI
            ['user_id' => 9232, 'email' => 'wesianggreyeni9@gmail.com'],      // WESI ANGGREYENI
            ['user_id' => 9233, 'email' => 'afriza.aja1993@gmail.com'],       // AFRIZA S.SI.GR
            ['user_id' => 9234, 'email' => 'obby.alanwidartha@gmail.com'],    // OBBI ALAN WIDARTHA, S.PD
            ['user_id' => 9235, 'email' => 'edilmanhalawa10@gmail.com'],      // EDILMAN HALAWA
        ];
    }

    /**
     * 4 peserta Lubuklinggau (#1) baru:
     * - #3 & #10 memakai email asli (tidak bentrok di DB).
     * - #15 Devi & #16 Dea memakai email placeholder karena pbvsiprovsumsel@gmail.com milik user #31.
     */
    protected function lubuklinggauNewRows(): array
    {
        return [
            [
                'name' => 'Peserta Lubuklinggau (sutha280887)',
                'username' => 'wasit.sutha280887.lubuk26',
                'email' => 'sutha280887@gmail.com',
                'jenis_kelamin' => null,
                'metadata' => [
                    'catatan_nama' => 'Nama belum lengkap di daftar sumber; cek kecocokan dengan user #9228/#9231 bila diperlukan.',
                ],
            ],
            [
                'name' => 'Siti Ayu Risma Putri',
                'username' => 'wasit.siti.ayu.risma.lubuk26',
                'email' => 'sitiayurisma@gmail.com',
                'jenis_kelamin' => 'P',
                'metadata' => [],
            ],
            [
                'name' => 'Devi',
                'username' => 'wasit.devi.lubuk26',
                'email' => 'wasit.devi.lubuklinggau@pending.pbvsi.or.id',
                'jenis_kelamin' => 'P',
                'metadata' => [
                    'email_sumber' => 'pbvsiprovsumsel@gmail.com',
                    'catatan_email' => 'Email sumber bentrok dengan user #31 (ANGGILIA KAROLINA); wajib ganti dengan email pribadi.',
                ],
            ],
            [
                'name' => 'Dea',
                'username' => 'wasit.dea.lubuk26',
                'email' => 'wasit.dea.lubuklinggau@pending.pbvsi.or.id',
                'jenis_kelamin' => 'P',
                'metadata' => [
                    'email_sumber' => 'pbvsiprovsumsel@gmail.com',
                    'catatan_email' => 'Email sumber bentrok dengan user #31 (ANGGILIA KAROLINA); wajib ganti dengan email pribadi.',
                ],
            ],
        ];
    }
}
