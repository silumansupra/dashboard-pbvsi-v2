<?php

namespace App\Console\Commands;

use App\Models\KursusKegiatan;
use App\Models\KursusPeserta;
use App\Services\BunnyCDNService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SyncKursusAssetsToBunny extends Command
{
    protected $signature = 'kursus:sync-bunny';
    protected $description = 'Upload foto, KTP peserta kursus, dan TTD pengajar yang masih lokal ke BunnyCDN dan perbarui path database';

    public function handle(BunnyCDNService $bunny): int
    {
        $pesertas = KursusPeserta::with(['user.profile'])->get();
        $fotoCount = 0;
        $ktpCount = 0;
        $ttdCount = 0;
        $failed = 0;

        $this->info("Memeriksa {$pesertas->count()} peserta kursus...");

        foreach ($pesertas as $p) {
            $user = $p->user;
            if (!$user) {
                continue;
            }

            // 1. Pas Foto peserta
            $fotoLocal = $user->avatar_path ?: $p->foto_import_path;
            if ($fotoLocal && $this->isLocalKursusAsset($fotoLocal)) {
                $fullFoto = public_path(ltrim($fotoLocal, '/'));
                $ext = pathinfo($fullFoto, PATHINFO_EXTENSION) ?: 'jpeg';
                $filename = 'foto-' . $user->id . '-' . Str::slug(Str::limit($user->name, 20, '')) . '.' . $ext;
                $remote = $bunny->upload($fullFoto, 'uploads/kursus/peserta/foto', $filename);
                if ($remote) {
                    $user->avatar_path = $remote;
                    $user->save();
                    $p->foto_import_path = $remote;
                    $p->save();
                    $fotoCount++;
                    $this->line("  [FOTO] {$user->name} -> {$remote}");
                } else {
                    $failed++;
                    $this->error("  [GAGAL FOTO] {$user->name}");
                }
            }

            // 2. KTP peserta
            $profile = $user->profile;
            $ktpLocal = $profile?->ktp_path ?: $p->ktp_import_path;
            if ($ktpLocal && $this->isLocalKursusAsset($ktpLocal)) {
                $fullKtp = public_path(ltrim($ktpLocal, '/'));
                $ext = pathinfo($fullKtp, PATHINFO_EXTENSION) ?: 'jpeg';
                $filename = 'ktp-' . $user->id . '-' . Str::slug(Str::limit($user->name, 20, '')) . '.' . $ext;
                $remote = $bunny->upload($fullKtp, 'uploads/kursus/peserta/ktp', $filename);
                if ($remote) {
                    if ($profile) {
                        $profile->ktp_path = $remote;
                        $profile->save();
                    }
                    $p->ktp_import_path = $remote;
                    $p->save();
                    $ktpCount++;
                    $this->line("  [KTP]  {$user->name} -> {$remote}");
                } else {
                    $failed++;
                    $this->error("  [GAGAL KTP] {$user->name}");
                }
            }
        }

        // 3. TTD Staf Pengajar jika masih lokal
        foreach (KursusKegiatan::all() as $keg) {
            $narasumber = $keg->narasumber ?? [];
            $changed = false;
            foreach ($narasumber as $idx => $ns) {
                $ttd = $ns['ttd_path'] ?? null;
                if ($ttd && $this->isLocalKursusAsset($ttd)) {
                    $fullTtd = public_path(ltrim($ttd, '/'));
                    $remote = $bunny->upload($fullTtd, 'uploads/kursus/ttd');
                    if ($remote) {
                        $narasumber[$idx]['ttd_path'] = $remote;
                        $changed = true;
                        $ttdCount++;
                    }
                }
            }
            if ($changed) {
                $keg->narasumber = $narasumber;
                $keg->save();
            }
        }

        $this->info("Selesai! Foto={$fotoCount}, KTP={$ktpCount}, TTD={$ttdCount}, Gagal={$failed}");
        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    protected function isLocalKursusAsset(string $path): bool
    {
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return false;
        }
        $clean = ltrim($path, '/');
        return str_starts_with($clean, 'uploads/kursus/') && file_exists(public_path($clean));
    }
}
