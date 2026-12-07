<?php

namespace Database\Seeders;

use App\Models\KursusKegiatan;
use App\Models\KursusMateri;
use App\Models\KursusPeserta;
use App\Models\Pengprov;
use App\Models\Role;
use App\Models\SertifikatTemplate;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Wasit;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeder update kalender revisi & import 29 peserta Wasit Maluku Utara (Ternate 2026).
 * Aman dijalankan di production (idempotent & non-destructive).
 */
class KursusWasitUpdate2026Seeder extends Seeder
{
    public function run(): void
    {
        $wasitTpl = SertifikatTemplate::where('kode_template', 'KURSUS_WASIT_2026')->first();
        $roleWasit = Role::where('name', 'wasit')->first();
        $pengprovMalut = Pengprov::where('nama_pengprov', 'like', '%MALUKU UTARA%')->first();

        // 1. Koreksi kalender sesuai DATABASE KURSUS ..._newRevisi.xlsx
        // #1 Lubuklinggau Juni 2026 ternyata WASIT PASIR
        $keg1 = KursusKegiatan::where('lokasi_kursus', 'like', '%Lubuklinggau%')
            ->where('tanggal_mulai', '2026-06-22')
            ->first();
        if ($keg1) {
            $keg1->update([
                'nama_kegiatan' => 'Kursus Wasit Bolavoli Pantai Tingkat Nasional - Lubuklinggau (Juni 2026)',
                'bidang_kursus' => 'WASIT',
                'kategori_bidang' => 'VOLI_PANTAI',
                'template_id' => $wasitTpl?->id ?: $keg1->template_id,
            ]);
            if ($keg1->pesertas()->count() === 0) {
                $keg1->materis()->delete();
                $materiWasit = [
                    ['Perkembangan Permainan Bolavoli', 2],
                    ['Sejarah Perwasitan Bolavoli', 2],
                    ['Dasar Dan Kode Etik Perwasitan', 2],
                    ['Organisasi PBVSI / FIVB', 2],
                    ['Interpretasi / Peraturan Permainan', 18],
                    ['Teknik Permainan Bolavoli', 4],
                    ['Isyarat Tangan Wasit', 4],
                    ['Administrasi / Sistem Pertandingan', 6],
                    ['Pengisian Score Sheet', 6],
                    ['Leadership (Kepemimpinan) Olah Raga', 2],
                    ['Praktek Mewasiti', 40],
                    ['Diskusi', 6],
                    ['Ujian Lisan / Tertulis', 8],
                    ['Ujian Praktek', 14],
                ];
                foreach ($materiWasit as $idx => [$judul, $jam]) {
                    KursusMateri::create([
                        'kegiatan_id' => $keg1->id,
                        'judul_materi' => $judul,
                        'jam_pelajaran' => $jam,
                        'urutan' => $idx + 1,
                    ]);
                }
            }
        }

        // #7 Lubuklinggau Okt 2026: update narasumber jika masih kosong
        $kegLubukOkt = KursusKegiatan::where('lokasi_kursus', 'like', '%Lubuklinggau%')
            ->where('tanggal_mulai', '2026-10-18')
            ->first();
        if ($kegLubukOkt && empty($kegLubukOkt->narasumber)) {
            $kegLubukOkt->update([
                'narasumber' => [
                    ['nama' => 'Gugi Gustaman', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                    ['nama' => 'Dr. Drs. Agus Djumaedi, M.Si', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                ],
            ]);
        }

        // #8 DKI Jakarta: 07 - 13 Desember 2026
        $kegJkt = KursusKegiatan::where('lokasi_kursus', 'like', '%DKI JAKARTA%')->first();
        if ($kegJkt) {
            $kegJkt->update([
                'nama_kegiatan' => 'Kursus Pelatih Bolavoli Indoor Tingkat Nasional - DKI Jakarta (Des 2026)',
                'tanggal_mulai' => '2026-12-07',
                'tanggal_selesai' => '2026-12-13',
                'tanggal_label' => '07 - 13 Desember 2026',
                'status_kegiatan' => 'BERJALAN',
                'narasumber' => !empty($kegJkt->narasumber) ? $kegJkt->narasumber : [
                    ['nama' => 'Machfud Irsyada', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                    ['nama' => 'Eko Waluyo', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                ],
            ]);
        }

        // #9 Aceh: 21 - 29 Maret 2027
        $kegAceh = KursusKegiatan::where('lokasi_kursus', 'like', '%ACEH%')->first();
        if ($kegAceh) {
            $kegAceh->update([
                'nama_kegiatan' => 'Kursus Wasit & Pelatih Bolavoli Indoor Tingkat Nasional - Aceh (Maret 2027)',
                'tanggal_mulai' => '2027-03-21',
                'tanggal_selesai' => '2027-03-29',
                'tanggal_label' => '21 - 29 Maret 2027',
                'status_kegiatan' => 'TERJADWAL',
                'narasumber' => !empty($kegAceh->narasumber) ? $kegAceh->narasumber : [
                    ['nama' => 'Gugi Gustaman', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                    ['nama' => 'Machfud Irsyada', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                    ['nama' => 'Sudjianto', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                    ['nama' => 'Indra Muflih', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                ],
            ]);
        }

        // 2. Import 29 Peserta Wasit Maluku Utara (Ternate, 17 - 23 Juni 2026)
        $kegMalut = KursusKegiatan::where('lokasi_kursus', 'like', '%Ternate%')->first();
        $csvPath = public_path('uploads/kursus/wasit-malut-2026/daftar_peserta_wasit_malut.csv');

        if (!$kegMalut || !file_exists($csvPath)) {
            return;
        }

        $parseTtl = function (?string $ttl): array {
            $ttl = trim((string) $ttl);
            if ($ttl === '') {
                return [null, null];
            }
            $bulanMap = [
                'JANUARI' => '01', 'FEBRUARI' => '02', 'MARET' => '03', 'APRIL' => '04',
                'MEI' => '05', 'JUNI' => '06', 'JULI' => '07', 'AGUSTUS' => '08',
                'SEPTEMBER' => '09', 'OKTOBER' => '10', 'NOVEMBER' => '11', 'DESEMBER' => '12',
            ];
            $upper = Str::upper($ttl);
            $tglLahir = null;
            $tempat = null;

            if (preg_match('/(\d{1,2})\s+(JANUARI|FEBRUARI|MARET|APRIL|MEI|JUNI|JULI|AGUSTUS|SEPTEMBER|OKTOBER|NOVEMBER|DESEMBER)\s+(\d{4})/', $upper, $m)) {
                $tglStr = $m[3] . '-' . $bulanMap[$m[2]] . '-' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
                try {
                    $tglLahir = Carbon::createFromFormat('Y-m-d', $tglStr)->toDateString();
                } catch (\Throwable) {
                    $tglLahir = null;
                }
                $prefix = trim(str_replace($m[0], '', $upper), " ,.-");
                $tempat = $prefix !== '' ? Str::title($prefix) : null;
            } elseif (str_contains($ttl, ',')) {
                $parts = explode(',', $ttl, 2);
                $tempat = trim($parts[0]) !== '' ? Str::title(trim($parts[0])) : null;
            }

            return [$tempat, $tglLahir];
        };

        if (($handle = fopen($csvPath, 'r')) !== false) {
            fgetcsv($handle); // header
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 13) {
                    continue;
                }
                $nama = trim((string) $row[1]);
                if ($nama === '') {
                    continue;
                }

                [$tempatLahir, $tanggalLahir] = $parseTtl($row[2] ?? '');
                $jkRaw = Str::upper(trim((string) ($row[3] ?? '')));
                $jk = Str::contains($jkRaw, ['PEREMPUAN', 'WANITA']) ? 'P' : 'L';
                $alamat = trim((string) ($row[8] ?? ''));
                $pengalaman = trim((string) ($row[9] ?? ''));
                $hpClean = trim((string) ($row[10] ?? ''));
                $fotoRel = !empty($row[12]) ? 'uploads/kursus/wasit-malut-2026/' . str_replace('Foto/', 'foto/', $row[12]) : null;

                // Cocokkan user lama via 9 digit terakhir No HP
                $user = null;
                if ($hpClean !== '') {
                    $hpDigits = preg_replace('/[^0-9]/', '', $hpClean);
                    if (strlen($hpDigits) >= 9) {
                        $hpSuffix = substr($hpDigits, -9);
                        $user = User::whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '.', '') LIKE ?", ['%' . $hpSuffix])->first();
                    }
                }

                if (!$user) {
                    $baseSlug = Str::slug(Str::limit($nama, 24, ''), '.');
                    $username = 'wasit.' . $baseSlug . '.' . substr(md5($nama . $hpClean . $kegMalut->id), 0, 4);
                    $user = User::create([
                        'uuid' => (string) Str::uuid(),
                        'name' => $nama,
                        'username' => $username,
                        'email' => $username . '@pending.pbvsi.or.id',
                        'phone' => $hpClean ?: null,
                        'password' => Hash::make(Str::random(16)),
                        'avatar_path' => $fotoRel,
                        'is_active' => true,
                    ]);
                } elseif (empty($user->avatar_path) && $fotoRel) {
                    $user->avatar_path = $fotoRel;
                    $user->save();
                }

                if ($roleWasit) {
                    $user->roles()->syncWithoutDetaching([$roleWasit->id]);
                }

                $profile = UserProfile::firstOrNew(['user_id' => $user->id]);
                if (empty($profile->jenis_kelamin)) {
                    $profile->jenis_kelamin = $jk;
                }
                if (empty($profile->tempat_lahir) && $tempatLahir) {
                    $profile->tempat_lahir = $tempatLahir;
                }
                if (empty($profile->tanggal_lahir) && $tanggalLahir) {
                    $profile->tanggal_lahir = $tanggalLahir;
                }
                if (empty($profile->alamat) && $alamat !== '') {
                    $profile->alamat = $alamat;
                }
                if (empty($profile->verification_status)) {
                    $profile->verification_status = 'PENDING';
                }
                $profile->save();

                Wasit::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'pengprov_id' => $pengprovMalut?->id ?? $kegMalut->pengprov_id,
                        'kategori_wasit' => 'INDOOR',
                        'tingkat_wasit' => 'Nasional',
                        'status_aktif' => true,
                        'catatan_perwasitan' => $pengalaman !== '' && $pengalaman !== '-' ? $pengalaman : null,
                    ]
                );

                KursusPeserta::firstOrCreate(
                    [
                        'kegiatan_id' => $kegMalut->id,
                        'user_id' => $user->id,
                    ],
                    [
                        'activation_token' => Str::random(40),
                        'asal_daerah' => 'Maluku Utara',
                        'no_hp_import' => $hpClean ?: null,
                        'foto_import_path' => $fotoRel,
                        'status_pembayaran' => 'LUNAS',
                        'status_kelulusan' => 'PENDING',
                        'metadata' => [
                            'agama' => trim((string) ($row[4] ?? '')),
                            'status_perkawinan' => trim((string) ($row[5] ?? '')),
                            'pendidikan' => trim((string) ($row[6] ?? '')),
                            'pekerjaan' => trim((string) ($row[7] ?? '')),
                            'pengalaman' => $pengalaman,
                        ],
                    ]
                );
            }
            fclose($handle);
        }
    }
}
