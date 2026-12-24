<?php

namespace Database\Seeders;

use App\Models\KursusPeserta;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Wasit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Seeder revert untuk KursusWasitKalbarLubuklinggau2026Seeder.
 * Membaca snapshot JSON dari storage/app/seeder_backups/kursus_wasit_kalbar_lubuk_2026_snapshot.json
 * dan mengembalikan seluruh perubahan ke kondisi semula di dalam satu DB::transaction().
 */
class KursusWasitKalbarLubuklinggau2026RevertSeeder extends Seeder
{
    public function run(): void
    {
        $snapshotFile = storage_path(KursusWasitKalbarLubuklinggau2026Seeder::SNAPSHOT_PATH);
        if (!File::exists($snapshotFile)) {
            $this->command?->warn('Snapshot tidak ditemukan: ' . $snapshotFile . '. Tidak ada yang di-revert.');
            return;
        }

        $snapshot = json_decode((string) File::get($snapshotFile), true);
        if (!is_array($snapshot)) {
            throw new \RuntimeException('File snapshot JSON tidak valid: ' . $snapshotFile);
        }

        $counts = [
            'deleted_peserta' => 0,
            'deleted_wasit' => 0,
            'deleted_profile' => 0,
            'deleted_user' => 0,
            'restored_peserta_fields' => 0,
            'restored_wasit_kategori' => 0,
            'restored_user_email' => 0,
        ];

        DB::transaction(function () use ($snapshot, &$counts) {
            // 1. Hapus kursus_peserta yang dibuat seeder
            $pesertaIds = $snapshot['created_peserta_ids'] ?? [];
            if (!empty($pesertaIds)) {
                $counts['deleted_peserta'] = KursusPeserta::whereIn('id', $pesertaIds)->delete();
            }

            // 2. Hapus member_wasit, core_user_profiles, dan core_users yang dibuat seeder (urutan aman FK)
            $wasitIds = $snapshot['created_wasit_ids'] ?? [];
            if (!empty($wasitIds)) {
                $counts['deleted_wasit'] = Wasit::whereIn('id', $wasitIds)->delete();
            }

            $profileIds = $snapshot['created_profile_ids'] ?? [];
            if (!empty($profileIds)) {
                $counts['deleted_profile'] = UserProfile::whereIn('id', $profileIds)->delete();
            }

            $userIds = $snapshot['created_user_ids'] ?? [];
            if (!empty($userIds)) {
                DB::table('core_model_has_roles')
                    ->where('model_type', User::class)
                    ->whereIn('model_id', $userIds)
                    ->delete();
                $counts['deleted_user'] = User::whereIn('id', $userIds)->delete();
            }

            // 3. Kembalikan field kursus_peserta yang diubah (mis. #157 JAMINUDIN)
            foreach (($snapshot['updated_peserta_fields'] ?? []) as $pesertaId => $fields) {
                $peserta = KursusPeserta::find((int) $pesertaId);
                if ($peserta && is_array($fields)) {
                    $peserta->update($fields);
                    $counts['restored_peserta_fields']++;
                }
            }

            // 4. Kembalikan kategori_wasit ke nilai awal (INDOOR)
            foreach (($snapshot['updated_wasit_kategori'] ?? []) as $wasitId => $oldKategori) {
                $wasit = Wasit::find((int) $wasitId);
                if ($wasit) {
                    $wasit->kategori_wasit = $oldKategori;
                    $wasit->save();
                    $counts['restored_wasit_kategori']++;
                }
            }

            // 5. Kembalikan email core_users ke nilai awal (ref...@pbvsi.or.id)
            foreach (($snapshot['updated_users_email'] ?? []) as $userId => $oldEmail) {
                $user = User::find((int) $userId);
                if ($user) {
                    $user->email = $oldEmail;
                    $user->save();
                    $counts['restored_user_email']++;
                }
            }
        });

        // Arsipkan snapshot agar tidak terhapus bila ingin diaudit ulang
        $archived = $snapshotFile . '.reverted-' . now()->format('Ymd-His');
        File::move($snapshotFile, $archived);

        $this->command?->info(sprintf(
            'Revert selesai. Deleted(peserta=%d, wasit=%d, profile=%d, user=%d) | Restored(peserta_fields=%d, wasit_kat=%d, user_email=%d) | Snapshot diarsipkan ke: %s',
            $counts['deleted_peserta'],
            $counts['deleted_wasit'],
            $counts['deleted_profile'],
            $counts['deleted_user'],
            $counts['restored_peserta_fields'],
            $counts['restored_wasit_kategori'],
            $counts['restored_user_email'],
            basename($archived)
        ));
    }
}
