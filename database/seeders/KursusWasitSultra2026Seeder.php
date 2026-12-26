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
 * Seeder UPSERT 48 peserta:
 * - Kegiatan #5: Kursus Wasit Bolavoli Tingkat Nasional - Sulawesi Tenggara (Juli 2026)
 *
 * Aman & idempotent:
 * - Mencocokkan user eksisting via NIK -> email -> 9 digit terakhir No. HP.
 * - 10 peserta tanpa email memakai placeholder {username}@pending.pbvsi.or.id.
 * - #10 DARNA, Amd.Farm diperbaiki dari ihyanzeen@gmailcom -> ihyanzeen@gmail.com.
 * - #9 SARYUNITA, S.Pd.I (NIK 15 digit) di-import apa adanya dengan catatan di metadata.
 * - Seluruh member_wasit memakai pengprov_id = 30 (PENGPROV PBVSI SULAWESI TENGGARA).
 * - Menyimpan snapshot rollback ke storage/app/seeder_backups/kursus_wasit_sultra_2026_snapshot.json.
 */
class KursusWasitSultra2026Seeder extends Seeder
{
    public const SNAPSHOT_PATH = 'app/seeder_backups/kursus_wasit_sultra_2026_snapshot.json';
    public const BATCH_TAG = 'wasit_sultra_2026';
    public const KEGIATAN_ID = 5;
    public const PENGPROV_SULTRA_ID = 30;

    public function run(): void
    {
        $kegiatan = KursusKegiatan::find(self::KEGIATAN_ID);
        if (!$kegiatan) {
            throw new \RuntimeException('Kegiatan #' . self::KEGIATAN_ID . ' (Sulawesi Tenggara) tidak ditemukan di kursus_kegiatan.');
        }

        $roleWasit = Role::where('name', 'wasit')->first();
        if (!$roleWasit) {
            throw new \RuntimeException('Role "wasit" tidak ditemukan di core_roles.');
        }

        $snapshotFile = storage_path(self::SNAPSHOT_PATH);
        $snapshot = File::exists($snapshotFile)
            ? json_decode((string) File::get($snapshotFile), true)
            : [
                'batch' => self::BATCH_TAG,
                'kegiatan_id' => self::KEGIATAN_ID,
                'created_at' => now()->toIso8601String(),
                'created_user_ids' => [],
                'created_profile_ids' => [],
                'created_wasit_ids' => [],
                'created_peserta_ids' => [],
                'attached_role_user_ids' => [],
            ];

        $stats = [
            'users_created' => 0,
            'users_reused' => 0,
            'peserta_created' => 0,
            'peserta_updated' => 0,
            'placeholder_emails' => 0,
        ];

        DB::transaction(function () use ($kegiatan, $roleWasit, &$snapshot, &$stats) {
            foreach (self::rows() as $row) {
                $no = $row['no'];
                $nama = trim($row['nama']);
                $jk = $row['jenis_kelamin'];
                $daerah = $row['asal_daerah'] ?: null;
                $nikClean = preg_replace('/[^0-9]/', '', (string) ($row['nik'] ?? ''));
                $hpClean = trim((string) ($row['no_hp'] ?? ''));
                $emailRaw = trim((string) ($row['email'] ?? ''));
                $emailValid = $emailRaw !== '' && filter_var($emailRaw, FILTER_VALIDATE_EMAIL)
                    ? strtolower($emailRaw)
                    : null;

                $user = null;
                if ($nikClean !== '') {
                    $user = UserProfile::where('nik', $nikClean)->first()?->user;
                }
                if (!$user && $emailValid) {
                    $user = User::whereRaw('LOWER(email) = ?', [$emailValid])->first();
                }
                if (!$user && $hpClean !== '') {
                    $hpDigits = preg_replace('/[^0-9]/', '', $hpClean);
                    if (strlen($hpDigits) >= 9) {
                        $hpSuffix = substr($hpDigits, -9);
                        $user = User::whereRaw(
                            "REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '.', '') LIKE ?",
                            ['%' . $hpSuffix]
                        )->first();
                    }
                }

                if (!$user) {
                    $baseSlug = Str::slug(Str::limit($nama, 24, ''), '.');
                    $username = 'wasit.' . $baseSlug . '.' . substr(md5($nama . $nikClean . $kegiatan->id . ':' . $no), 0, 4);
                    $emailTaken = $emailValid
                        ? User::whereRaw('LOWER(email) = ?', [$emailValid])->exists()
                        : false;

                    $userEmail = ($emailValid && !$emailTaken)
                        ? $emailValid
                        : ($username . '@pending.pbvsi.or.id');

                    if (str_ends_with($userEmail, '@pending.pbvsi.or.id')) {
                        $stats['placeholder_emails']++;
                    }

                    $user = User::create([
                        'uuid' => (string) Str::uuid(),
                        'name' => $nama,
                        'username' => $username,
                        'email' => $userEmail,
                        'phone' => $hpClean !== '' ? $hpClean : null,
                        'password' => Hash::make(Str::random(16)),
                        'is_active' => true,
                        'is_profile_completed' => false,
                    ]);
                    $snapshot['created_user_ids'][] = $user->id;
                    $stats['users_created']++;
                } else {
                    $stats['users_reused']++;
                }

                if (!$user->roles()->where('core_roles.id', $roleWasit->id)->exists()) {
                    $user->roles()->attach($roleWasit->id);
                    $snapshot['attached_role_user_ids'][] = $user->id;
                }

                $profile = UserProfile::where('user_id', $user->id)->first();
                if (!$profile) {
                    $profile = UserProfile::create([
                        'user_id' => $user->id,
                        'nik' => $nikClean !== '' ? $nikClean : null,
                        'jenis_kelamin' => $jk,
                        'verification_status' => 'PENDING',
                    ]);
                    $snapshot['created_profile_ids'][] = $profile->id;
                } else {
                    $dirty = false;
                    if (empty($profile->nik) && $nikClean !== '') {
                        $profile->nik = $nikClean;
                        $dirty = true;
                    }
                    if (empty($profile->jenis_kelamin) && $jk) {
                        $profile->jenis_kelamin = $jk;
                        $dirty = true;
                    }
                    if (empty($profile->verification_status)) {
                        $profile->verification_status = 'PENDING';
                        $dirty = true;
                    }
                    if ($dirty) {
                        $profile->save();
                    }
                }

                $wasit = Wasit::where('user_id', $user->id)->first();
                if (!$wasit) {
                    $wasit = Wasit::create([
                        'user_id' => $user->id,
                        'pengprov_id' => self::PENGPROV_SULTRA_ID,
                        'kategori_wasit' => $kegiatan->kategori_bidang ?: 'INDOOR',
                        'tingkat_wasit' => $kegiatan->level_tingkat ?: 'Nasional',
                        'status_aktif' => true,
                    ]);
                    $snapshot['created_wasit_ids'][] = $wasit->id;
                }

                $metadata = array_merge([
                    'seeder_batch' => self::BATCH_TAG,
                    'no_urut' => $no,
                ], $row['metadata'] ?? []);

                $peserta = KursusPeserta::where('kegiatan_id', $kegiatan->id)
                    ->where('user_id', $user->id)
                    ->first();

                if ($peserta) {
                    $peserta->update([
                        'asal_daerah' => $daerah,
                        'nik_import' => $nikClean !== '' ? $nikClean : null,
                        'no_hp_import' => $hpClean !== '' ? $hpClean : null,
                        'email_import' => $emailValid,
                        'status_pembayaran' => 'LUNAS',
                        'metadata' => array_merge($peserta->metadata ?? [], $metadata),
                    ]);
                    $stats['peserta_updated']++;
                } else {
                    $peserta = KursusPeserta::create([
                        'kegiatan_id' => $kegiatan->id,
                        'user_id' => $user->id,
                        'activation_token' => Str::random(40),
                        'asal_daerah' => $daerah,
                        'nik_import' => $nikClean !== '' ? $nikClean : null,
                        'no_hp_import' => $hpClean !== '' ? $hpClean : null,
                        'email_import' => $emailValid,
                        'status_pembayaran' => 'LUNAS',
                        'status_kelulusan' => 'PENDING',
                        'metadata' => $metadata,
                    ]);
                    $snapshot['created_peserta_ids'][] = $peserta->id;
                    $stats['peserta_created']++;
                }
            }
        });

        foreach (['created_user_ids', 'created_profile_ids', 'created_wasit_ids', 'created_peserta_ids', 'attached_role_user_ids'] as $key) {
            $snapshot[$key] = array_values(array_unique($snapshot[$key]));
        }

        File::ensureDirectoryExists(dirname($snapshotFile));
        File::put($snapshotFile, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->command?->info(sprintf(
            '[%s] Selesai. User baru: %d | User eksisting: %d | Peserta baru: %d | Peserta updated: %d | Placeholder email: %d | Snapshot: %s',
            self::BATCH_TAG,
            $stats['users_created'],
            $stats['users_reused'],
            $stats['peserta_created'],
            $stats['peserta_updated'],
            $stats['placeholder_emails'],
            self::SNAPSHOT_PATH
        ));
    }

    /**
     * 48 data peserta yang sudah dirapikan gelar, spasi ganda, KAB., dan email.
     */
    public static function rows(): array
    {
        return [
            ['no' => 1, 'nama' => 'LILAN ARDILAN, S.Pd', 'jenis_kelamin' => 'P', 'asal_daerah' => 'KAB. KONAWE UTARA / SULTRA', 'nik' => '7404046707970001', 'no_hp' => '082353030989', 'email' => 'ardilanardilan83@gmail.com'],
            ['no' => 2, 'nama' => 'SUSIANTI', 'jenis_kelamin' => 'P', 'asal_daerah' => 'KAB. KONAWE UTARA / SULTRA', 'nik' => '7405066805950001', 'no_hp' => '082393126963', 'email' => 'sochinsaki@gmail.com'],
            ['no' => 3, 'nama' => 'MARSAWAN, S.IP', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. KONAWE SELATAN / SULTRA', 'nik' => '7405041506870002', 'no_hp' => '082293226262', 'email' => 'marsawan87@gmail.com'],
            ['no' => 4, 'nama' => 'NAIM MARNAI, S.Pd', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. KONAWE / SULTRA', 'nik' => '7402153005900001', 'no_hp' => '087851102390', 'email' => 'nhaim05marnai@gmail.com'],
            ['no' => 5, 'nama' => 'SRI MULIATFIN, S.Pd', 'jenis_kelamin' => 'P', 'asal_daerah' => null, 'nik' => null, 'no_hp' => null, 'email' => null, 'metadata' => ['data_belum_lengkap' => true, 'catatan_data' => 'Daerah, NIK, No. HP, dan email kosong di file sumber; memakai email placeholder @pending.pbvsi.or.id.']],
            ['no' => 6, 'nama' => 'MUSSAFRUDIN, S.IP', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. BOMBANA / SULTRA', 'nik' => '7406011903770001', 'no_hp' => '085298475582', 'email' => 'thiuszr19031977@gmail.com'],
            ['no' => 7, 'nama' => 'WARMAN HASNUN, S.Sos', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. MOROWALI / SULTENG', 'nik' => '7206052012750002', 'no_hp' => '085341250699', 'email' => 'warmanhasnun03@gmail.com'],
            ['no' => 8, 'nama' => 'SALDI', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. KOLAKA UTARA / SULTRA', 'nik' => '7408150210870002', 'no_hp' => '082236234166', 'email' => 'saldioma042@gmail.com', 'metadata' => ['highlight_excel' => 'Baris di-highlight biru di file sumber.']],
            ['no' => 9, 'nama' => 'SARYUNITA, S.Pd.I', 'jenis_kelamin' => 'P', 'asal_daerah' => 'KAB. KONAWE UTARA / SULTRA', 'nik' => '740914408870002', 'no_hp' => '081241965970', 'email' => 'saryunitaasmana@gmail.com', 'metadata' => ['nik_perlu_verifikasi' => true, 'catatan_nik' => 'NIK sumber hanya 15 digit (740914408870002); sedang dikonfirmasi ke peserta.']],
            ['no' => 10, 'nama' => 'DARNA, Amd.Farm', 'jenis_kelamin' => 'P', 'asal_daerah' => 'KAB. PARIGI / SULTENG', 'nik' => '7208016311870001', 'no_hp' => '082290888869', 'email' => 'ihyanzeen@gmail.com', 'metadata' => ['email_sumber' => 'ihyanzeen@gmailcom', 'catatan_email' => 'Diperbaiki dari ihyanzeen@gmailcom menjadi ihyanzeen@gmail.com.']],
            ['no' => 11, 'nama' => 'ISMAIL', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. MOROWALI / SULTENG', 'nik' => '7324041009910001', 'no_hp' => '085927361505', 'email' => 'ismaillau2010@gmail.com'],
            ['no' => 12, 'nama' => 'LINI ASWINDA, S.Pd', 'jenis_kelamin' => 'P', 'asal_daerah' => 'KAB. KONAWE / SULTRA', 'nik' => '7402196701890001', 'no_hp' => '082239894512', 'email' => 'liniaswinda@gmail.com'],
            ['no' => 13, 'nama' => 'TAOFIK', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. PARIGI MOUTONG / SULTENG', 'nik' => '7208011103790001', 'no_hp' => '089677541222', 'email' => 'upik.t79@gmail.com'],
            ['no' => 14, 'nama' => 'RANDHY RAHMAT, SM', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. BANGGAI KEPULAUAN / SULTENG', 'nik' => '7207181311950001', 'no_hp' => '085340074561', 'email' => 'rahmatrandhy00@gmail.com'],
            ['no' => 15, 'nama' => 'NI MADE TRISNAWATI FRANSISKA, S.Pd', 'jenis_kelamin' => 'P', 'asal_daerah' => 'KAB. BANGGAI / SULTENG', 'nik' => '7102184108880001', 'no_hp' => '082271071125', 'email' => 'iqafransiska451@gmail.com'],
            ['no' => 16, 'nama' => 'ALEXANDRO MASUMPARIT, S.Pd', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. BANGGAI / SULTENG', 'nik' => '7201102608860001', 'no_hp' => '082393698722', 'email' => 'aex4383@gmail.com'],
            ['no' => 17, 'nama' => 'NIARTIN HAMIDI', 'jenis_kelamin' => 'P', 'asal_daerah' => null, 'nik' => null, 'no_hp' => null, 'email' => null, 'metadata' => ['data_belum_lengkap' => true, 'catatan_data' => 'Daerah, NIK, No. HP, dan email kosong di file sumber; memakai email placeholder @pending.pbvsi.or.id.']],
            ['no' => 18, 'nama' => 'NURKADI POKOMBUA', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. BANGGAI KEPULAUAN / SULTENG', 'nik' => '7207062308820001', 'no_hp' => '085398890068', 'email' => 'pokombuanurkadi@gmail.com'],
            ['no' => 19, 'nama' => 'YAN HARYANTO, S.Pd', 'jenis_kelamin' => 'L', 'asal_daerah' => null, 'nik' => null, 'no_hp' => null, 'email' => null, 'metadata' => ['data_belum_lengkap' => true, 'catatan_data' => 'Daerah, NIK, No. HP, dan email kosong di file sumber; memakai email placeholder @pending.pbvsi.or.id.']],
            ['no' => 20, 'nama' => 'AWALUDIN, S.Pd', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. KONAWE SELATAN / SULTRA', 'nik' => '7405020107740034', 'no_hp' => '081245684495', 'email' => 'awalaopa1985@gmail.com'],
            ['no' => 21, 'nama' => 'LD. ALI RAHMAN', 'jenis_kelamin' => 'L', 'asal_daerah' => null, 'nik' => null, 'no_hp' => null, 'email' => null, 'metadata' => ['data_belum_lengkap' => true, 'catatan_data' => 'Daerah, NIK, No. HP, dan email kosong di file sumber; memakai email placeholder @pending.pbvsi.or.id.']],
            ['no' => 22, 'nama' => 'HARDIANSA, S.Pd', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. BANGGAI / SULTENG', 'nik' => '7201041803890001', 'no_hp' => '085240102119', 'email' => 'hardimoayu89@gmail.com'],
            ['no' => 23, 'nama' => 'BUDI SERTIAWAN, SE', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. BANGGAI / SULTENG', 'nik' => '7201102010950003', 'no_hp' => '085757749003', 'email' => 'stwnbudi08@gmail.com', 'metadata' => ['highlight_excel' => 'Sel email di-highlight biru di file sumber.']],
            ['no' => 24, 'nama' => 'ANDRI INDRAWAN, S.S.T.Pi', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. KONAWE SELATAN / SULTRA', 'nik' => '7405010305910003', 'no_hp' => '082386984118', 'email' => 'indrawanandri691@gmail.com'],
            ['no' => 25, 'nama' => 'ABD. WAHID, S.Pd., M.Pd', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. MUNA / SULTRA', 'nik' => '7403200204810001', 'no_hp' => '081213443894', 'email' => 'laodempangu@gmail.com'],
            ['no' => 26, 'nama' => 'ASMAIN, A.Ma.Pd., Or', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. KONAWE / SULTRA', 'nik' => '7402201507880001', 'no_hp' => '083155918217', 'email' => 'asmainhamid173@gmail.com'],
            ['no' => 27, 'nama' => 'FADLI ANWAR, S.Pd., Gr', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. DONGGALA / SULTENG', 'nik' => '7208081512920001', 'no_hp' => '082334281601', 'email' => 'fadlipjok92@gmail.com'],
            ['no' => 28, 'nama' => 'ASWAN', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. MOROWALI / SULTENG', 'nik' => '7206092302890001', 'no_hp' => '085705749236', 'email' => 'aswanmorowali61@gmail.com'],
            ['no' => 29, 'nama' => 'KAMARUDIN, S.Pd., M.Pd', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KOTA KENDARI / SULTRA', 'nik' => '7405130804770002', 'no_hp' => '085255356391', 'email' => 'kamarudinsmanam@gmail.com'],
            ['no' => 30, 'nama' => 'IRMAN FERDIANSYAH', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. KONAWE SELATAN / SULTRA', 'nik' => '7405190402930002', 'no_hp' => '085351416320', 'email' => 'ferdiansyahirman98@gmail.com'],
            ['no' => 31, 'nama' => 'HERLAN RUMBAYAN, S.Si', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. BOMBANA / SULTRA', 'nik' => '7406041109970001', 'no_hp' => '081243347644', 'email' => 'herlan05voliball@gmail.com'],
            ['no' => 32, 'nama' => 'RAHMATULLAH, S.Pd', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. BOMBANA / SULTRA', 'nik' => '7406012011920001', 'no_hp' => '085255208279', 'email' => 'rahmatullah.spd201192@gmail.com'],
            ['no' => 33, 'nama' => 'KAPTEN INF. SURIYADI', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. BUTON UTARA / SULTRA', 'nik' => '7471082911760001', 'no_hp' => '081144702011', 'email' => 'suriyadijihan@gmail.com'],
            ['no' => 34, 'nama' => 'RODI SUGARBIN', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. BUTON SELATAN / SULTRA', 'nik' => null, 'no_hp' => null, 'email' => null, 'metadata' => ['data_belum_lengkap' => true, 'catatan_data' => 'NIK, No. HP, dan email kosong di file sumber; memakai email placeholder @pending.pbvsi.or.id.']],
            ['no' => 35, 'nama' => 'MAHNI, S.Pd', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. KONAWE SELATAN / SULTRA', 'nik' => '7405201003800003', 'no_hp' => '085342592445', 'email' => 'mahnibaito@gmail.com'],
            ['no' => 36, 'nama' => 'ASRAN, S.Pd., Gr', 'jenis_kelamin' => 'L', 'asal_daerah' => null, 'nik' => null, 'no_hp' => null, 'email' => null, 'metadata' => ['data_belum_lengkap' => true, 'catatan_data' => 'Daerah, NIK, No. HP, dan email kosong di file sumber; memakai email placeholder @pending.pbvsi.or.id.']],
            ['no' => 37, 'nama' => 'ASRIN RENDELANGI, S.Pd., M.M', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. KONAWE SELATAN / SULTRA', 'nik' => '7405030101830002', 'no_hp' => '081343834678', 'email' => 'asrinrendelangi@gmail.com'],
            ['no' => 38, 'nama' => 'JAYANTI DJINAR, S.Pd', 'jenis_kelamin' => 'P', 'asal_daerah' => 'KAB. KOLAKA / SULTRA', 'nik' => '7401015610850003', 'no_hp' => '085281821367', 'email' => 'djinar85@gmail.com'],
            ['no' => 39, 'nama' => 'DHARMA YANTO', 'jenis_kelamin' => 'L', 'asal_daerah' => null, 'nik' => null, 'no_hp' => null, 'email' => null, 'metadata' => ['data_belum_lengkap' => true, 'catatan_data' => 'Daerah, NIK, No. HP, dan email kosong di file sumber; memakai email placeholder @pending.pbvsi.or.id.']],
            ['no' => 40, 'nama' => 'ASWAN', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. BUTON TENGAH / SULTRA', 'nik' => '7405111204860001', 'no_hp' => '082345154323', 'email' => 'aswanwan409@gmail.com'],
            ['no' => 41, 'nama' => 'VISKA AMALIA', 'jenis_kelamin' => 'P', 'asal_daerah' => null, 'nik' => null, 'no_hp' => null, 'email' => null, 'metadata' => ['data_belum_lengkap' => true, 'catatan_data' => 'Daerah, NIK, No. HP, dan email kosong di file sumber; memakai email placeholder @pending.pbvsi.or.id.']],
            ['no' => 42, 'nama' => 'ARMINSYAH, S.Pd., Gr', 'jenis_kelamin' => 'L', 'asal_daerah' => null, 'nik' => null, 'no_hp' => null, 'email' => null, 'metadata' => ['data_belum_lengkap' => true, 'catatan_data' => 'Daerah, NIK, No. HP, dan email kosong di file sumber; memakai email placeholder @pending.pbvsi.or.id.']],
            ['no' => 43, 'nama' => 'LA ODE ASHARI RERE', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. MOROWALI / SULTENG', 'nik' => '7403150606880202', 'no_hp' => '081341917898', 'email' => 'asharirere469@gmail.com'],
            ['no' => 44, 'nama' => 'AKRIM JAYA TAMBURAKA, S.Sos', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. KONAWE SELATAN / SULTRA', 'nik' => '7405092109770001', 'no_hp' => '082187144158', 'email' => 'akrimjayatamburaka@gmail.com'],
            ['no' => 45, 'nama' => 'PITRIANI', 'jenis_kelamin' => 'P', 'asal_daerah' => 'KOTA KENDARI / SULTRA', 'nik' => '7471094608820001', 'no_hp' => '082194494740', 'email' => 'fitrianimangidi@gmail.com'],
            ['no' => 46, 'nama' => 'MUSDIN, S.Pd', 'jenis_kelamin' => 'L', 'asal_daerah' => null, 'nik' => null, 'no_hp' => null, 'email' => null, 'metadata' => ['data_belum_lengkap' => true, 'catatan_data' => 'Daerah, NIK, No. HP, dan email kosong di file sumber; memakai email placeholder @pending.pbvsi.or.id.']],
            ['no' => 47, 'nama' => 'AKMAL JUNAEDI, S.A.P', 'jenis_kelamin' => 'L', 'asal_daerah' => 'KAB. KOLAKA UTARA / SULTRA', 'nik' => '7408102804880001', 'no_hp' => '082237559755', 'email' => 'akmalkolut95@gmail.com'],
            ['no' => 48, 'nama' => 'ROS, S.Sos', 'jenis_kelamin' => 'P', 'asal_daerah' => 'KAB. KOLAKA UTARA / SULTRA', 'nik' => '7408044206740001', 'no_hp' => '085255308370', 'email' => 'roslottong@gmail.com'],
        ];
    }
}
