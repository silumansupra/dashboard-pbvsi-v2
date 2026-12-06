<?php

namespace App\Console\Commands;

use App\Models\Edisi;
use App\Models\Klub;
use App\Models\OfficialTim;
use App\Models\Pemain;
use App\Models\PesertaTim;
use App\Models\Roster;
use App\Models\SertifikatTemplate;
use App\Models\SertifikatTerbit;
use App\Models\User;
use App\Models\Wasit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ZipArchive;

class ImportKejurnasU192026 extends Command
{
    protected $signature = 'pbvsi:import-u19-2026 {--file=D:/Dataku/DataLukman/Kerjoan-2/pbvsi/sertifikat/Database_Pemain_U19_2026.xlsx}';
    protected $description = 'Import & UPSERT data Kejurnas U-19 2026 (Buletin #10 & Database Pemain Excel) ke db_pbvsi_v2 serta generate sertifikat';

    protected array $teamNameCorrections = [
        'EKA MANDIRI AJL JAYA' => 'EKA MANDIRI AJI JAYA',
        'PASUNDAN KT, BANDUNG' => 'PASUNDAN KT. BANDUNG',
        '02C CIPARAY' => 'O2C CIPARAY',
        'UNIVERSITAS NEGER PADANG VOLLEYBALL CLUB' => 'UNIVERSITAS NEGERI PADANG VOLLEYBALL CLUB',
        'UNIVERSITAS NEGER! PADANG VOLLEYBALL CLUB' => 'UNIVERSITAS NEGERI PADANG VOLLEYBALL CLUB',
        'MITRA JATAYU VOLLEBALL CLUB' => 'MITRA JATAYU VOLLEYBALL CLUB',
        'DUA LAODE UFC SULTRA' => 'DUA LAODE UFC SULTRA',
        'DUALAODE UFC SULTRA' => 'DUA LAODE UFC SULTRA',
    ];

    protected array $putraJuara = [
        'IND' => 'JUARA I',
        'ATL' => 'JUARA II',
        'GNV' => 'JUARA III',
        'PSD' => 'JUARA IV',
    ];

    protected array $putriJuara = [
        'O2C' => 'JUARA I',
        'WHN' => 'JUARA II',
        'JSS' => 'JUARA III',
        'PVC' => 'JUARA IV',
    ];

    // Penghargaan individu dari Buletin #10 (halaman 2 & 6)
    protected array $playerAwards = [
        'PA|IND|PUTRA BAGUS HIDAYATULLOH' => 'BEST MIDDLE BLOCKER & MVP',
        'PA|ATL|RISMANA MUNIAR DITTO' => 'BEST OUTSIDE HITTER',
        'PA|IND|IKBAL AGUS PRATAMA' => 'BEST OUTSIDE HITTER',
        'PA|IND|RISQI PRAWIRO NEGORO' => 'BEST OPPOSITE SPIKER',
        'PA|GNV|AKBAR RIZQY PURNOMOSIDI' => 'BEST MIDDLE BLOCKER',
        'PA|ATL|FAIRUZ TRI ARDIONO' => 'BEST SETTER',
        'PA|IND|M. RAFLI DIAZ ARILA' => 'BEST LIBERO',
        'PI|O2C|TINA SYIFA SABILA SALIM' => 'BEST OUTSIDE HITTER & MVP',
        'PI|JSS|SALWA SYAKURI BARRU ANA' => 'BEST OUTSIDE HITTER',
        'PI|O2C|ARIMBI SYIFANA ANDAYANI' => 'BEST OPPOSITE SPIKER',
        'PI|WHN|NURFADILA' => 'BEST MIDDLE BLOCKER',
        'PI|WHN|ALMA JILLIAN SYAFINA' => 'BEST MIDDLE BLOCKER',
        'PI|O2C|SHAKIRA AYU TIRTA WIJAYA' => 'BEST SETTER',
        'PI|PVC|NATHANIA PUTRI PRASETYA' => 'BEST LIBERO',
    ];

    // Pelatih & Asisten Semifinalis dari Buletin #10 (halaman 10-13)
    protected array $semifinalCoaches = [
        'PA|IND' => [
            ['HEAD_COACH', 'Lestari Mulyono'],
            ['AST_COACH_1', 'Ahmad Grahari'],
            ['AST_COACH_2', 'Dedi Maryono'],
        ],
        'PA|ATL' => [
            ['HEAD_COACH', 'Udi Hermanto'],
            ['AST_COACH_1', 'Rudal Pradini'],
            ['AST_COACH_2', 'Lukman Rohhadi'],
        ],
        'PA|GNV' => [
            ['HEAD_COACH', 'Gilang Ramadhan'],
            ['AST_COACH_1', 'Maria Dwiningtyas'],
            ['AST_COACH_2', 'Koko Prasetyo Darkuncoro'],
        ],
        'PA|PSD' => [
            ['HEAD_COACH', 'M. Aldi Juan Syahputra, S.Pd.'],
            ['AST_COACH_1', 'Mohamad Gelar Cipta, M.Pd.'],
            ['AST_COACH_2', 'Agung Gumbira, M.Pd.'],
        ],
        'PI|O2C' => [
            ['HEAD_COACH', 'Angga Hasan Mubarok'],
            ['AST_COACH_1', 'Cherry Hartono'],
        ],
        'PI|WHN' => [
            ['HEAD_COACH', 'Risco Herlambang Matulesy, S.IP.'],
            ['AST_COACH_1', 'Zulnan Budiansyah'],
            ['AST_COACH_2', 'Agus Priatna'],
        ],
        'PI|JSS' => [
            ['HEAD_COACH', 'Markoji'],
            ['AST_COACH_1', 'Syafrudin Yunior'],
        ],
        'PI|PVC' => [
            ['HEAD_COACH', 'Ayub Hidayat'],
            ['AST_COACH_1', 'Andi Pertama Putro'],
            ['AST_COACH_2', 'Wenny Evitasari'],
        ],
    ];

    // Wasit Semifinal & Final dari Buletin #10 (halaman 10-13)
    protected array $semifinalReferees = [
        'Rizki Ahmad Fauzi',
        'Nicho Thomas',
        'Bondan Ariansyah',
        'Moh Qosim Nurseha',
        'Erwin Nizar Priambodo',
        'Falitulloh Efendi',
        'Enggun Gunawan',
        'Rachmat Maulana Al Amin',
    ];

    public function handle(): int
    {
        $file = $this->option('file');
        if (!file_exists($file)) {
            $this->error("File tidak ditemukan: {$file}");
            return 1;
        }

        $this->info('=== IMPORT & UPSERT KEJURNAS U-19 2026 ===');

        // 1. Update metadata Edisi kejurnas-u19-2026
        $edisi = Edisi::where('slug_edisi', 'kejurnas-u19-2026')->firstOrFail();
        $edisi->update([
            'nama_edisi' => 'Kejuaraan Nasional Bolavoli Junior U-19 Tahun 2026 Gresik',
            'kota_tuan_rumah' => 'Gresik',
            'venue_utama' => 'GOR Pusponegoro (WEP)',
            'tanggal_mulai' => '2026-11-21',
            'tanggal_selesai' => '2026-11-29',
            'status_edisi' => 'FINISHED',
            'show_sertifikat_publik' => true,
            'logo_sertifikat_path' => $edisi->logo_sertifikat_path ?: 'assets/sertifikat/logo/logo_kejurnas_u19_2025.jpg',
        ]);
        $this->info("Edisi diperbarui: {$edisi->nama_edisi} (ID: {$edisi->id})");

        // 2. Pastikan template sertifikat Kejurnas U-19 2026 tersedia
        $template = SertifikatTemplate::updateOrCreate(
            ['kode_template' => 'KEJURNAS_U19_2026'],
            [
                'nama_template' => 'Template Kejurnas U-19 Tahun 2026 Gresik',
                'tipe_sertifikat' => 'KEJURNAS_PESERTA',
                'edisi_id' => $edisi->id,
                'blade_view' => 'sertifikat.templates.u19_2026',
                'orientasi' => 'P',
                'background_image_path' => 'bg-sertifikat-kejurnas-u19-2026.pdf',
                'text_header' => 'KEJUARAAN NASIONAL BOLAVOLI U-19 TAHUN 2026',
                'text_subheader' => 'PIAGAM PENGHARGAAN',
                'text_description' => 'Atas partisipasi dan prestasinya pada Kejuaraan Nasional Bolavoli Junior U-19 Tahun 2026 yang diselenggarakan di Gresik pada tanggal 21 – 29 November 2026.',
                'text_bottom_2' => 'Gresik, 29 November 2026',
                'asset_ttd_kanan' => 'ttd_imam_stempel_new-2.png',
                'is_active' => true,
            ]
        );

        // 3. Parse Excel
        $rows = $this->parseXlsx($file);
        $this->info('Baris Excel terbaca: ' . count($rows));

        // Preload cache untuk pencocokan cepat tanpa duplikasi
        $clubsByName = [];
        foreach (Klub::all() as $c) {
            $clubsByName[$this->normName($c->nama_klub)] = $c;
        }

        $playersExact = [];
        $playersByNameGender = [];
        foreach (Pemain::select('id', 'nama_lengkap', 'tanggal_lahir', 'jenis_kelamin', 'user_id')->get() as $p) {
            $n = $this->normName($p->nama_lengkap);
            $d = $p->tanggal_lahir ? $p->tanggal_lahir->format('Y-m-d') : '';
            $playersExact[$n . '|' . $d] = $p;
            $playersByNameGender[$n . '|' . $p->jenis_kelamin][] = $p;
        }

        $stats = [
            'klub_baru' => 0,
            'tim_upsert' => 0,
            'pemain_existing_exact' => 0,
            'pemain_existing_name' => 0,
            'pemain_baru' => 0,
            'roster_upsert' => 0,
            'official_upsert' => 0,
            'cert_upsert' => 0,
        ];

        $teamCache = [];
        $usedNumbers = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $r) {
                $rawName = trim((string) ($r['D'] ?? ''));
                if ($rawName === '') {
                    continue;
                }

                $namaPemain = $this->cleanPersonName($rawName);
                $namaPunggung = $this->cleanPersonName(trim((string) ($r['E'] ?? ''))) ?: $namaPemain;
                $gender = strtoupper(trim((string) ($r['O'] ?? 'PA')));
                if (!in_array($gender, ['PA', 'PI'])) {
                    $gender = 'PA';
                }

                $teamCode = strtoupper(trim((string) ($r['P'] ?? '')));
                $rawTeamName = strtoupper(trim((string) ($r['Q'] ?? $r['L'] ?? '')));
                $teamName = $this->teamNameCorrections[$rawTeamName] ?? $rawTeamName;

                $dob = $this->parseExcelDate($r['G'] ?? null);
                $weight = $this->parseNumeric($r['H'] ?? null, 30, 150);
                $height = $this->parseNumeric($r['I'] ?? null, 130, 225);
                if ($height === null && is_numeric($r['I'] ?? null) && (int) $r['I'] === 71) {
                    $height = 171;
                }
                $spike = $this->parseNumeric($r['J'] ?? null, 180, 410);
                $block = $this->parseNumeric($r['K'] ?? null, 180, 410);
                $posisi = $this->cleanPosition((string) ($r['C'] ?? 'OH'));
                $isCaptain = ((string) ($r['N'] ?? '0')) === '1';
                $isLibero = $posisi === 'L';

                // A. UPSERT Klub (org_klub)
                $normTeam = $this->normName($teamName);
                $klub = $clubsByName[$normTeam] ?? null;
                if (!$klub) {
                    // Cek kecocokan substring untuk nama klub seperti BINTANG MAHAMERU -> BINTANG MAHAMERU BEKASI
                    foreach ($clubsByName as $kNorm => $kObj) {
                        if (strlen($normTeam) >= 8 && str_contains($kNorm, $normTeam)) {
                            $klub = $kObj;
                            break;
                        }
                    }
                }
                if (!$klub) {
                    $kodeKlub = $teamCode ?: strtoupper(Str::random(4));
                    if (Klub::where('kode_klub', $kodeKlub)->exists()) {
                        $kodeKlub = $kodeKlub . '-' . strtoupper(Str::random(3));
                    }
                    $klub = Klub::create([
                        'kode_klub' => $kodeKlub,
                        'nama_klub' => $teamName,
                        'status_verifikasi' => 'VERIFIED',
                    ]);
                    $clubsByName[$normTeam] = $klub;
                    $stats['klub_baru']++;
                }

                // B. UPSERT Peserta Tim (trn_peserta_tim)
                $teamKey = $gender . '|' . $teamCode;
                if (!isset($teamCache[$teamKey])) {
                    $pesertaTim = PesertaTim::updateOrCreate(
                        [
                            'edisi_id' => $edisi->id,
                            'kode_tim' => $teamCode,
                            'kategori_gender' => $gender,
                        ],
                        [
                            'klub_id' => $klub->id,
                            'pengprov_id' => $klub->pengprov_id,
                            'nama_tim' => $teamName,
                            'status_verifikasi' => 'VERIFIED',
                            'is_active' => true,
                        ]
                    );
                    $teamCache[$teamKey] = $pesertaTim;
                    $usedNumbers[$pesertaTim->id] = Roster::where('peserta_tim_id', $pesertaTim->id)
                        ->pluck('pemain_id', 'nomor_punggung')
                        ->toArray();
                    $stats['tim_upsert']++;
                } else {
                    $pesertaTim = $teamCache[$teamKey];
                }

                // C. Match / UPSERT Pemain (member_pemain)
                $normPemain = $this->normName($namaPemain);
                $pemain = null;

                if ($dob && isset($playersExact[$normPemain . '|' . $dob])) {
                    $pemain = $playersExact[$normPemain . '|' . $dob];
                    $stats['pemain_existing_exact']++;
                } elseif (isset($playersByNameGender[$normPemain . '|' . $gender])) {
                    foreach ($playersByNameGender[$normPemain . '|' . $gender] as $cand) {
                        $candDob = $cand->tanggal_lahir ? $cand->tanggal_lahir->format('Y-m-d') : null;
                        if (!$candDob || !$dob || abs((int) substr($candDob, 0, 4) - (int) substr($dob, 0, 4)) <= 1) {
                            $pemain = $cand;
                            if (!$candDob && $dob) {
                                $pemain->update(['tanggal_lahir' => $dob]);
                            }
                            $stats['pemain_existing_name']++;
                            break;
                        }
                    }
                }

                if (!$pemain) {
                    $pemain = Pemain::create([
                        'klub_id' => $klub->id,
                        'pengprov_id' => $klub->pengprov_id,
                        'nama_lengkap' => $namaPemain,
                        'nama_punggung' => $namaPunggung,
                        'jenis_kelamin' => $gender,
                        'tanggal_lahir' => $dob,
                        'posisi_utama' => $posisi,
                        'status_verifikasi' => 'VERIFIED',
                    ]);
                    $playersExact[$normPemain . '|' . ($dob ?? '')] = $pemain;
                    $playersByNameGender[$normPemain . '|' . $gender][] = $pemain;
                    $stats['pemain_baru']++;
                }

                // D. UPSERT Roster (trn_roster) dengan penjaga nomor punggung unik per tim
                $existingRoster = Roster::where('peserta_tim_id', $pesertaTim->id)
                    ->where('pemain_id', $pemain->id)
                    ->first();

                if ($existingRoster) {
                    $noPunggung = $existingRoster->nomor_punggung;
                } else {
                    $noRaw = (int) preg_replace('/[^0-9]/', '', (string) ($r['B'] ?? '0'));
                    $noPunggung = $noRaw > 0 ? $noRaw : 90;
                    while (isset($usedNumbers[$pesertaTim->id][$noPunggung]) && $usedNumbers[$pesertaTim->id][$noPunggung] != $pemain->id) {
                        $noPunggung++;
                    }
                }
                $usedNumbers[$pesertaTim->id][$noPunggung] = $pemain->id;

                Roster::updateOrCreate(
                    [
                        'peserta_tim_id' => $pesertaTim->id,
                        'pemain_id' => $pemain->id,
                    ],
                    [
                        'nomor_punggung' => $noPunggung,
                        'nama_jersey' => $namaPunggung,
                        'posisi_bermain' => $posisi,
                        'tinggi_cm' => $height,
                        'berat_kg' => $weight,
                        'spike_reach_cm' => $spike,
                        'block_reach_cm' => $block,
                        'is_captain' => $isCaptain,
                        'is_libero' => $isLibero,
                        'status_verifikasi' => 'VERIFIED',
                    ]
                );
                $stats['roster_upsert']++;

                // E. UPSERT Sertifikat Pemain
                $juaraPredikat = $gender === 'PA'
                    ? ($this->putraJuara[$teamCode] ?? 'PESERTA')
                    : ($this->putriJuara[$teamCode] ?? 'PESERTA');

                $awardKey = $gender . '|' . $teamCode . '|' . $namaPemain;
                $award = $this->playerAwards[$awardKey] ?? null;
                $finalPredikat = $award ? ($juaraPredikat . ' & ' . $award) : $juaraPredikat;

                $this->upsertCert([
                    'template_id' => $template->id,
                    'penerima_tipe' => 'PEMAIN',
                    'penerima_id' => $pemain->id,
                    'user_id' => $pemain->user_id,
                    'edisi_id' => $edisi->id,
                    'peserta_tim_id' => $pesertaTim->id,
                    'nama_penerima' => $namaPemain,
                    'asal_instansi_tim' => $teamName,
                    'equipe' => $gender,
                    'jabatan_peran' => 'Pemain',
                    'predikat' => $finalPredikat,
                    'tanggal_terbit' => '2026-11-29',
                    'metadata' => [
                        'kode_tim' => $teamCode,
                        'nomor_punggung' => $noPunggung,
                        'posisi' => $posisi,
                        'award' => $award,
                    ],
                ]);
                $stats['cert_upsert']++;
            }

            // 4. Input Pelatih & Asisten Semifinalis dari Buletin #10
            $tplPelatih = SertifikatTemplate::firstOrCreate(
                ['kode_template' => 'KEJURNAS_U19_2026_PELATIH'],
                [
                    'nama_template' => 'Template Kejurnas U-19 Tahun 2026 - Pelatih',
                    'tipe_sertifikat' => 'KURSUS_PELATIH',
                    'edisi_id' => $edisi->id,
                    'blade_view' => $template->blade_view,
                    'orientasi' => $template->orientasi,
                    'background_image_path' => $template->background_image_path,
                    'layout_config' => $template->layout_config,
                    'is_active' => true,
                ]
            );
            foreach ($this->semifinalCoaches as $tKey => $coaches) {
                $pesertaTim = $teamCache[$tKey] ?? null;
                if (!$pesertaTim) {
                    continue;
                }
                [$gender, $teamCode] = explode('|', $tKey);
                $juaraPredikat = $gender === 'PA'
                    ? ($this->putraJuara[$teamCode] ?? 'PESERTA')
                    : ($this->putriJuara[$teamCode] ?? 'PESERTA');

                foreach ($coaches as [$jabatan, $coachName]) {
                    $upperCoach = strtoupper(trim($coachName));
                    $officialTim = OfficialTim::updateOrCreate(
                        [
                            'peserta_tim_id' => $pesertaTim->id,
                            'jabatan' => $jabatan,
                        ],
                        [
                            'nama_lengkap' => $upperCoach,
                            'status_verifikasi' => 'VERIFIED',
                        ]
                    );
                    $stats['official_upsert']++;

                    $jabatanLabel = $jabatan === 'HEAD_COACH' ? 'Pelatih Kepala' : 'Asisten Pelatih';
                    $this->upsertCert([
                        'template_id' => $tplPelatih->id,
                        'penerima_tipe' => 'PELATIH',
                        'penerima_id' => $officialTim->id,
                        'edisi_id' => $edisi->id,
                        'peserta_tim_id' => $pesertaTim->id,
                        'nama_penerima' => $upperCoach,
                        'asal_instansi_tim' => $pesertaTim->nama_tim,
                        'equipe' => $gender,
                        'jabatan_peran' => $jabatanLabel,
                        'predikat' => strtoupper($jabatanLabel) . ' - ' . $juaraPredikat,
                        'tanggal_terbit' => '2026-11-29',
                    ]);
                    $stats['cert_upsert']++;
                }
            }

            // 5. Input Sertifikat Wasit Semifinal & Final dari Buletin #10
            $tplWasit = SertifikatTemplate::firstOrCreate(
                ['kode_template' => 'KEJURNAS_U19_2026_WASIT'],
                [
                    'nama_template' => 'Template Kejurnas U-19 Tahun 2026 - Wasit',
                    'tipe_sertifikat' => 'KURSUS_WASIT',
                    'edisi_id' => $edisi->id,
                    'blade_view' => $template->blade_view,
                    'orientasi' => $template->orientasi,
                    'background_image_path' => $template->background_image_path,
                    'layout_config' => $template->layout_config,
                    'is_active' => true,
                ]
            );
            foreach ($this->semifinalReferees as $refName) {
                $upperRef = strtoupper(trim($refName));
                $matchedUser = User::where('name', $upperRef)->first();
                $matchedWasit = $matchedUser ? Wasit::where('user_id', $matchedUser->id)->first() : null;

                $this->upsertCert([
                    'template_id' => $tplWasit->id,
                    'penerima_tipe' => 'WASIT',
                    'penerima_id' => $matchedWasit?->id,
                    'user_id' => $matchedUser?->id,
                    'edisi_id' => $edisi->id,
                    'nama_penerima' => $upperRef,
                    'asal_instansi_tim' => 'PP. PBVSI',
                    'jabatan_peran' => 'Wasit Nasional (Semifinal/Final)',
                    'predikat' => 'WASIT BERTUGAS',
                    'tanggal_terbit' => '2026-11-29',
                ]);
                $stats['cert_upsert']++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Import gagal: ' . $e->getMessage() . ' on line ' . $e->getLine());
            return 1;
        }

        $this->info('=== IMPORT & UPSERT SELESAI ===');
        $this->table(['Metrik', 'Jumlah'], collect($stats)->map(fn ($v, $k) => [$k, $v])->values()->toArray());
        return 0;
    }

    protected function upsertCert(array $data): void
    {
        $seed = implode('|', [
            'u19_2026',
            $data['edisi_id'],
            $data['penerima_tipe'],
            $data['peserta_tim_id'] ?? '0',
            $data['nama_penerima'],
        ]);
        $hash = md5($seed);
        $uuid = sprintf('%s-%s-%s-%s-%s', substr($hash, 0, 8), substr($hash, 8, 4), substr($hash, 12, 4), substr($hash, 16, 4), substr($hash, 20, 12));

        $existing = SertifikatTerbit::where('uuid_verifikasi', $uuid)->first();
        if ($existing) {
            $existing->update($data);
            return;
        }

        $prefix = 'PBVSI/' . substr($data['penerima_tipe'], 0, 3) . '/202611/E' . $data['edisi_id'];
        $seq = SertifikatTerbit::where('nomor_sertifikat', 'like', $prefix . '/%')->count() + 1;
        do {
            $nomor = $prefix . '/' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            $seq++;
        } while (SertifikatTerbit::where('nomor_sertifikat', $nomor)->exists());

        $data['uuid_verifikasi'] = $uuid;
        $data['nomor_sertifikat'] = $nomor;
        $data['status_aktif'] = true;

        SertifikatTerbit::create($data);
    }

    protected function parseXlsx(string $path): array
    {
        $zip = new ZipArchive();
        $zip->open($path);

        $sharedStrings = [];
        if (($ss = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $xml = simplexml_load_string($ss);
            foreach ($xml->si as $si) {
                $text = '';
                if (isset($si->t)) {
                    $text = (string) $si->t;
                } elseif (isset($si->r)) {
                    foreach ($si->r as $r) {
                        $text .= (string) $r->t;
                    }
                }
                $sharedStrings[] = $text;
            }
        }

        $sheetXml = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
        $rows = [];
        foreach ($sheetXml->sheetData->row as $idx => $row) {
            $rData = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                preg_match('/([A-Z]+)/', $ref, $m);
                $col = $m[1];
                $val = (string) $c->v;
                if ((string) $c['t'] === 's') {
                    $val = $sharedStrings[(int) $val] ?? '';
                }
                $rData[$col] = $val;
            }
            if (!empty($rData)) {
                $rows[] = $rData;
            }
        }
        $zip->close();

        // Hapus baris header pertama
        array_shift($rows);
        return $rows;
    }

    protected function normName(string $name): string
    {
        $name = strtoupper(trim($name));
        $name = preg_replace('/[^A-Z0-9\s]/', ' ', $name);
        return trim(preg_replace('/\s+/', ' ', $name));
    }

    protected function cleanPersonName(string $name): string
    {
        $name = str_replace(['|', '—', '–', '~', '$'], ['I', '', '', '', 'S'], $name);
        $name = preg_replace('/^1(?=[A-Z]{2,})/', 'I ', $name);
        $name = preg_replace('/\s+/', ' ', trim($name));
        return strtoupper($name);
    }

    protected function cleanPosition(string $pos): string
    {
        $pos = strtoupper(trim(str_replace(['~', '&S'], ['', ''], $pos)));
        if ($pos === '8' || $pos === '') {
            return 'OH';
        }
        return in_array($pos, ['S', 'OH', 'OP', 'MB', 'L']) ? $pos : 'OH';
    }

    protected function parseExcelDate(mixed $val): ?string
    {
        if (empty($val)) {
            return null;
        }
        if (is_numeric($val) && (float) $val > 10000) {
            return gmdate('Y-m-d', ((int) $val - 25569) * 86400);
        }
        $ts = strtotime((string) $val);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    protected function parseNumeric(mixed $val, int $min, int $max): ?float
    {
        if ($val === null || $val === '' || !is_numeric($val)) {
            return null;
        }
        $num = (float) $val;
        return ($num >= $min && $num <= $max) ? $num : null;
    }
}
