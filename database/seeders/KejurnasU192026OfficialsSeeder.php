<?php

namespace Database\Seeders;

use App\Models\Edisi;
use App\Models\OfficialTim;
use App\Models\PesertaTim;
use App\Models\SertifikatTemplate;
use App\Models\SertifikatTerbit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KejurnasU192026OfficialsSeeder extends Seeder
{
    public function run(): void
    {
        $edisi = Edisi::where('slug_edisi', 'kejurnas-u19-2026')->first();
        if (!$edisi) {
            $this->command?->error('Edisi kejurnas-u19-2026 tidak ditemukan.');
            return;
        }

        $jsonPath = database_path('seeders/data/u19_2026_officials.json');
        if (!file_exists($jsonPath)) {
            $this->command?->error('File u19_2026_officials.json tidak ditemukan.');
            return;
        }

        $tplPemain = SertifikatTemplate::where('kode_template', 'KEJURNAS_U19_2026')->first();
        $tplPelatih = SertifikatTemplate::firstOrCreate(
            ['kode_template' => 'KEJURNAS_U19_2026_PELATIH'],
            [
                'nama_template' => 'Template Kejurnas U-19 Tahun 2026 - Pelatih',
                'tipe_sertifikat' => 'KURSUS_PELATIH',
                'edisi_id' => $edisi->id,
                'blade_view' => $tplPemain?->blade_view ?? 'sertifikat.templates.u19_2026',
                'orientasi' => $tplPemain?->orientasi ?? 'P',
                'background_image_path' => $tplPemain?->background_image_path ?? 'bg-sertifikat-kejurnas-u19-2026.pdf',
                'layout_config' => $tplPemain?->layout_config,
                'is_active' => true,
            ]
        );
        $tplOfficial = SertifikatTemplate::firstOrCreate(
            ['kode_template' => 'KEJURNAS_U19_2026_OFFICIAL'],
            [
                'nama_template' => 'Template Kejurnas U-19 Tahun 2026 - Official',
                'tipe_sertifikat' => 'PENGHARGAAN',
                'edisi_id' => $edisi->id,
                'blade_view' => $tplPelatih->blade_view,
                'orientasi' => $tplPelatih->orientasi,
                'background_image_path' => $tplPelatih->background_image_path,
                'layout_config' => $tplPelatih->layout_config,
                'is_active' => true,
            ]
        );

        $putraJuara = ['IND' => 'JUARA I', 'ATL' => 'JUARA II', 'GNV' => 'JUARA III', 'PSD' => 'JUARA IV'];
        $putriJuara = ['O2C' => 'JUARA I', 'WHN' => 'JUARA II', 'JSS' => 'JUARA III', 'PVC' => 'JUARA IV'];

        $teamsByCode = [];
        foreach (PesertaTim::where('edisi_id', $edisi->id)->get() as $t) {
            $teamsByCode[$t->kategori_gender . '|' . $t->kode_tim] = $t;
        }

        // Nonaktifkan PA AIRU MIMIKA (mengundurkan diri)
        if (isset($teamsByCode['PA|ARM'])) {
            $arm = $teamsByCode['PA|ARM'];
            $arm->update(['is_active' => false]);
            SertifikatTerbit::where('peserta_tim_id', $arm->id)->update(['status_aktif' => false]);
        }

        $dataset = json_decode(file_get_contents($jsonPath), true) ?: [];

        DB::transaction(function () use ($dataset, $teamsByCode, $edisi, $tplPelatih, $tplOfficial, $putraJuara, $putriJuara) {
            foreach ($dataset as $row) {
                $team = $teamsByCode[$row['gender'] . '|' . $row['kode_tim']] ?? null;
                if (!$team) {
                    continue;
                }

                $juara = $row['gender'] === 'PA'
                    ? ($putraJuara[$team->kode_tim] ?? 'PESERTA')
                    : ($putriJuara[$team->kode_tim] ?? 'PESERTA');

                foreach ($row['officials'] as $o) {
                    [$jabatanEnum, $penerimaTipe, $jabatanLabel] = $this->mapRole($o['title']);

                    $off = OfficialTim::updateOrCreate(
                        [
                            'peserta_tim_id' => $team->id,
                            'nama_lengkap' => $o['name'],
                        ],
                        [
                            'jabatan' => $jabatanEnum,
                            'status_verifikasi' => 'VERIFIED',
                        ]
                    );

                    $tplId = $penerimaTipe === 'PELATIH' ? $tplPelatih->id : $tplOfficial->id;
                    $seed = "u19_2026|{$edisi->id}|{$penerimaTipe}|{$team->id}|{$o['name']}";
                    $hash = md5($seed);
                    $uuid = sprintf('%s-%s-%s-%s-%s', substr($hash, 0, 8), substr($hash, 8, 4), substr($hash, 12, 4), substr($hash, 16, 4), substr($hash, 20, 12));

                    $existing = SertifikatTerbit::where('uuid_verifikasi', $uuid)->first();
                    if ($existing) {
                        $existing->update([
                            'penerima_id' => $off->id,
                            'jabatan_peran' => $jabatanLabel,
                            'predikat' => strtoupper($jabatanLabel) . ' - ' . $juara,
                            'status_aktif' => (bool) $team->is_active,
                        ]);
                    } else {
                        $prefix = 'PBVSI/' . substr($penerimaTipe, 0, 3) . '/202611/E' . $edisi->id;
                        $seq = SertifikatTerbit::where('nomor_sertifikat', 'like', $prefix . '/%')->count() + 1;
                        do {
                            $nomor = $prefix . '/' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
                            $seq++;
                        } while (SertifikatTerbit::where('nomor_sertifikat', $nomor)->exists());

                        SertifikatTerbit::create([
                            'template_id' => $tplId,
                            'nomor_sertifikat' => $nomor,
                            'uuid_verifikasi' => $uuid,
                            'penerima_tipe' => $penerimaTipe,
                            'penerima_id' => $off->id,
                            'edisi_id' => $edisi->id,
                            'peserta_tim_id' => $team->id,
                            'nama_penerima' => $o['name'],
                            'asal_instansi_tim' => $team->nama_tim,
                            'equipe' => $team->kategori_gender,
                            'jabatan_peran' => $jabatanLabel,
                            'predikat' => strtoupper($jabatanLabel) . ' - ' . $juara,
                            'tanggal_terbit' => '2026-11-29',
                            'status_aktif' => (bool) $team->is_active,
                        ]);
                    }
                }
            }
        });

        $this->command?->info('KejurnasU192026OfficialsSeeder selesai (UPSERT aman tanpa menimpa layout production).');
    }

    protected function mapRole(string $title): array
    {
        $t = strtolower(trim($title));
        return match (true) {
            str_contains($t, 'head') && str_contains($t, 'coach') => ['HEAD_COACH', 'PELATIH', 'Pelatih Kepala'],
            (str_contains($t, '2nd') || str_contains($t, 'nd ') || str_contains($t, 'coach 2')) && str_contains($t, 'coach') => ['AST_COACH_2', 'PELATIH', 'Asisten Pelatih 2'],
            str_contains($t, 'ass') && str_contains($t, 'coach') => ['AST_COACH_1', 'PELATIH', 'Asisten Pelatih'],
            str_contains($t, 'ass') && str_contains($t, 'manag') => ['AST_MANAGER', 'OFFICIAL', 'Asisten Manajer'],
            str_contains($t, 'manag') => ['MANAGER', 'OFFICIAL', 'Manajer Tim'],
            str_contains($t, 'trainer') => ['TRAINER', 'OFFICIAL', 'Physical Trainer'],
            str_contains($t, 'therap') || str_contains($t, 'measure') => ['THERAPIST', 'OFFICIAL', 'Therapist'],
            str_contains($t, 'doc') || str_contains($t, 'med') => ['MEDIS', 'OFFICIAL', 'Medis'],
            default => ['TRAINER', 'OFFICIAL', ucwords($t)],
        };
    }
}
