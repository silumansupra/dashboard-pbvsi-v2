<?php

namespace App\Http\Controllers;

use App\Mail\KursusActivationMail;
use App\Models\KursusKegiatan;
use App\Models\KursusMateri;
use App\Models\KursusPeserta;
use App\Models\Pelatih;
use App\Models\Pengprov;
use App\Models\Role;
use App\Models\SertifikatTemplate;
use App\Models\SertifikatTerbit;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Wasit;
use App\Services\AuditLogService;
use App\Services\BunnyCDNService;
use App\Services\Sertifikat\SertifikatPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KursusAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = KursusKegiatan::with(['pengprov'])
            ->withCount(['materis', 'pesertas']);

        if ($request->filled('bidang')) {
            $query->where('bidang_kursus', $request->bidang);
        }
        if ($request->filled('level')) {
            $query->where('level_tingkat', $request->level);
        }
        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_kegiatan', 'like', "%{$q}%")
                    ->orWhere('lokasi_kursus', 'like', "%{$q}%")
                    ->orWhere('level_tingkat', 'like', "%{$q}%");
            });
        }

        $kegiatans = $query->orderByDesc('tanggal_mulai')->orderByDesc('id')->paginate(20)->withQueryString();
        $pengprovs = Pengprov::where('status_aktif', 1)->orderBy('nama_pengprov')->get();
        $templates = SertifikatTemplate::where('is_active', true)->orderBy('nama_template')->get();

        $stats = [
            'total_kegiatan' => KursusKegiatan::count(),
            'total_peserta' => KursusPeserta::count(),
            'belum_klaim' => KursusPeserta::whereNull('claimed_at')->count(),
            'lulus' => KursusPeserta::where('status_kelulusan', 'LULUS')->count(),
        ];

        $wasitLevels = Wasit::LEVELS;
        $pelatihLevels = Pelatih::LEVELS;

        return view('kursus.admin.index', compact(
            'kegiatans',
            'pengprovs',
            'templates',
            'stats',
            'wasitLevels',
            'pelatihLevels'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validateKegiatan($request);

        DB::beginTransaction();
        try {
            $kegiatan = KursusKegiatan::create($validated);

            if ($request->boolean('isi_materi_default', true)) {
                $this->seedDefaultMateri($kegiatan);
            }

            DB::commit();
            return redirect()->route('kursus.admin.show', $kegiatan->id)
                ->with('success', 'Kegiatan kursus berhasil dibuat beserta materi standar.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal membuat kegiatan: ' . $e->getMessage());
        }
    }

    public function update(Request $request, int $id)
    {
        $kegiatan = KursusKegiatan::findOrFail($id);
        $validated = $this->validateKegiatan($request);
        $kegiatan->update($validated);

        if ($request->input('redirect_to') === 'index') {
            return redirect()->route('kursus.admin.index')
                ->with('success', 'Data kegiatan kursus berhasil diperbarui.');
        }

        return redirect()->route('kursus.admin.show', $kegiatan->id)
            ->with('success', 'Data kegiatan kursus berhasil diperbarui.');
    }

    public function pesertaIndex(Request $request)
    {
        $query = KursusPeserta::with(['kegiatan.pengprov', 'user.profile']);

        if ($request->filled('kegiatan_id')) {
            $query->where('kegiatan_id', $request->kegiatan_id);
        }
        if ($request->filled('bidang')) {
            $query->whereHas('kegiatan', fn ($q) => $q->where('bidang_kursus', $request->bidang));
        }
        if ($request->filled('kelulusan')) {
            $query->where('status_kelulusan', $request->kelulusan);
        }
        if ($request->filled('klaim')) {
            if ($request->klaim === 'claimed') {
                $query->whereNotNull('claimed_at');
            } elseif ($request->klaim === 'unclaimed') {
                $query->whereNull('claimed_at');
            }
        }
        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('asal_daerah', 'like', "%{$q}%")
                    ->orWhere('nik_import', 'like', "%{$q}%")
                    ->orWhere('no_hp_import', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($uq) use ($q) {
                        $uq->where('name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    });
            });
        }

        $pesertas = $query->orderByDesc('id')->paginate(30)->withQueryString();
        $kegiatans = KursusKegiatan::orderByDesc('tanggal_mulai')->orderBy('nama_kegiatan')->get();

        $sertifikatMap = SertifikatTerbit::whereNotNull('kegiatan_kursus_id')
            ->get()
            ->keyBy(fn ($s) => $s->kegiatan_kursus_id . '-' . $s->user_id);

        $stats = [
            'total' => KursusPeserta::count(),
            'claimed' => KursusPeserta::whereNotNull('claimed_at')->count(),
            'verified' => KursusPeserta::whereHas('user.profile', fn ($q) => $q->where('verification_status', 'VERIFIED'))->count(),
            'lulus' => KursusPeserta::where('status_kelulusan', 'LULUS')->count(),
        ];

        return view('kursus.admin.peserta', compact('pesertas', 'kegiatans', 'sertifikatMap', 'stats'));
    }

    public function pesertaDetail(int $pesertaId)
    {
        $p = KursusPeserta::with(['kegiatan.pengprov', 'user.profile'])->findOrFail($pesertaId);
        $user = $p->user;
        $profile = $user?->profile;
        $wasit = $user ? Wasit::with('pengprov')->where('user_id', $user->id)->first() : null;
        $pelatih = $user ? Pelatih::with('pengprov')->where('user_id', $user->id)->first() : null;
        $cert = $p->resolveSertifikat();

        return response()->json([
            'id' => $p->id,
            'kegiatan_id' => $p->kegiatan_id,
            'nama_kegiatan' => $p->kegiatan?->nama_kegiatan,
            'bidang_kursus' => $p->kegiatan?->bidang_kursus,
            'level_tingkat' => $p->kegiatan?->level_tingkat,
            'nama' => $user?->name ?: '-',
            'username' => $user?->username ?: '-',
            'email' => $user?->email ?: '-',
            'email_import' => $p->email_import ?: '-',
            'phone' => $user?->phone ?: ($p->no_hp_import ?: '-'),
            'nik' => $profile?->nik ?: ($p->nik_import ?: '-'),
            'jenis_kelamin' => $profile?->jenis_kelamin === 'P' ? 'Perempuan' : ($profile?->jenis_kelamin === 'L' ? 'Laki-laki' : '-'),
            'tempat_lahir' => $profile?->tempat_lahir ?: '-',
            'tanggal_lahir' => $profile?->tanggal_lahir ? $profile->tanggal_lahir->format('d M Y') : '-',
            'alamat' => $profile?->alamat ?: '-',
            'asal_daerah' => $p->asal_daerah ?: '-',
            'verification_status' => strtoupper((string) ($profile?->verification_status ?: 'UNVERIFIED')),
            'rejection_reason' => $profile?->rejection_reason,
            'claimed_at' => $p->claimed_at ? $p->claimed_at->format('d M Y H:i') : null,
            'wa_sent_at' => $p->wa_sent_at ? $p->wa_sent_at->format('d M Y H:i') : null,
            'status_kelulusan' => $p->status_kelulusan,
            'nilai_akhir' => $p->nilai_akhir,
            'catatan' => $p->catatan,
            'metadata' => $p->metadata ?? [],
            'avatar_url' => $user?->avatar_url ?: asset('images/no-user.svg'),
            'ktp_url' => $profile?->ktp_url,
            'selfie_ktp_url' => $profile?->selfie_ktp_url,
            'wasit' => $wasit ? [
                'tingkat' => $wasit->tingkat_wasit,
                'kategori' => $wasit->kategori_wasit,
                'nomor_lisensi' => $wasit->nomor_lisensi_wasit,
                'catatan' => $wasit->catatan_perwasitan,
            ] : null,
            'pelatih' => $pelatih ? [
                'tingkat' => $pelatih->tingkat_pelatih,
                'nomor_lisensi' => $pelatih->nomor_lisensi_pelatih,
            ] : null,
            'sertifikat' => $cert ? [
                'id' => $cert->id,
                'nomor' => $cert->nomor_sertifikat,
                'pdf_url' => route('sertifikat.admin.pdf', $cert->id),
            ] : null,
            'preview_draft_url' => route('kursus.admin.peserta.preview_pdf', [$p->kegiatan_id, $p->id]),
            'wa_url' => route('kursus.admin.peserta.wa', [$p->kegiatan_id, $p->id]),
            'kelulusan_url' => route('kursus.admin.peserta.kelulusan', [$p->kegiatan_id, $p->id]),
        ]);
    }

    public function sertifikatIndex(Request $request)
    {
        $query = SertifikatTerbit::with(['template', 'kegiatanKursus', 'user'])
            ->whereNotNull('kegiatan_kursus_id');

        if ($request->filled('kegiatan_id')) {
            $query->where('kegiatan_kursus_id', $request->kegiatan_id);
        }
        if ($request->filled('penerima_tipe')) {
            $query->where('penerima_tipe', $request->penerima_tipe);
        }
        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_penerima', 'like', "%{$q}%")
                    ->orWhere('nomor_sertifikat', 'like', "%{$q}%")
                    ->orWhere('asal_instansi_tim', 'like', "%{$q}%");
            });
        }

        $sertifikats = $query->orderByDesc('id')->paginate(30)->withQueryString();
        $kegiatans = KursusKegiatan::orderByDesc('tanggal_mulai')->orderBy('nama_kegiatan')->get();
        $templates = SertifikatTemplate::where('is_active', true)
            ->whereIn('tipe_sertifikat', ['KURSUS_WASIT', 'KURSUS_PELATIH'])
            ->orderBy('nama_template')
            ->get();

        $stats = [
            'total' => SertifikatTerbit::whereNotNull('kegiatan_kursus_id')->count(),
            'wasit' => SertifikatTerbit::whereNotNull('kegiatan_kursus_id')->where('penerima_tipe', 'WASIT')->count(),
            'pelatih' => SertifikatTerbit::whereNotNull('kegiatan_kursus_id')->where('penerima_tipe', 'PELATIH')->count(),
            'aktif' => SertifikatTerbit::whereNotNull('kegiatan_kursus_id')->where('status_aktif', true)->count(),
        ];

        return view('kursus.admin.sertifikat', compact('sertifikats', 'kegiatans', 'templates', 'stats'));
    }

    public function destroy(int $id)
    {
        $kegiatan = KursusKegiatan::findOrFail($id);
        $kegiatan->delete();

        return redirect()->route('kursus.admin.index')
            ->with('success', 'Kegiatan kursus berhasil dihapus.');
    }

    public function show(Request $request, int $id)
    {
        $kegiatan = KursusKegiatan::with(['pengprov', 'materis', 'template'])->findOrFail($id);

        $pesertaQuery = KursusPeserta::with(['user.profile'])
            ->where('kegiatan_id', $kegiatan->id);

        if ($request->filled('kelulusan')) {
            $pesertaQuery->where('status_kelulusan', $request->kelulusan);
        }
        if ($request->filled('klaim')) {
            if ($request->klaim === 'claimed') {
                $pesertaQuery->whereNotNull('claimed_at');
            } elseif ($request->klaim === 'unclaimed') {
                $pesertaQuery->whereNull('claimed_at');
            }
        }
        if ($request->filled('q')) {
            $q = trim($request->q);
            $pesertaQuery->where(function ($sub) use ($q) {
                $sub->where('asal_daerah', 'like', "%{$q}%")
                    ->orWhere('nik_import', 'like', "%{$q}%")
                    ->orWhere('no_hp_import', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($uq) use ($q) {
                        $uq->where('name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    });
            });
        }

        $pesertas = $pesertaQuery->orderBy('id')->paginate(50)->withQueryString();
        $pengprovs = Pengprov::where('status_aktif', 1)->orderBy('nama_pengprov')->get();
        $templates = SertifikatTemplate::where('is_active', true)->orderBy('nama_template')->get();

        $sertifikatMap = SertifikatTerbit::where('kegiatan_kursus_id', $kegiatan->id)
            ->get()
            ->keyBy('user_id');

        $defaultTemplateId = $kegiatan->template_id ?: ($sertifikatMap->first()?->template_id);
        $latestTanggalTerbit = $sertifikatMap->max('tanggal_terbit');
        $defaultTanggalTerbit = $latestTanggalTerbit
            ? \Carbon\Carbon::parse($latestTanggalTerbit)->format('Y-m-d')
            : date('Y-m-d');

        $stats = [
            'total' => KursusPeserta::where('kegiatan_id', $kegiatan->id)->count(),
            'claimed' => KursusPeserta::where('kegiatan_id', $kegiatan->id)->whereNotNull('claimed_at')->count(),
            'lulus' => KursusPeserta::where('kegiatan_id', $kegiatan->id)->where('status_kelulusan', 'LULUS')->count(),
            'terbit' => $sertifikatMap->count(),
        ];

        $wasitLevels = Wasit::LEVELS;
        $pelatihLevels = Pelatih::LEVELS;

        $existingUserIds = KursusPeserta::where('kegiatan_id', $kegiatan->id)->pluck('user_id')->toArray();
        $masterPersonel = $kegiatan->bidang_kursus === 'WASIT'
            ? Wasit::with(['user.profile', 'pengprov'])->whereNotIn('user_id', $existingUserIds)->get()
            : Pelatih::with(['user.profile', 'pengprov'])->whereNotIn('user_id', $existingUserIds)->get();

        return view('kursus.admin.show', compact(
            'kegiatan',
            'pesertas',
            'pengprovs',
            'templates',
            'sertifikatMap',
            'stats',
            'wasitLevels',
            'pelatihLevels',
            'masterPersonel',
            'defaultTemplateId',
            'defaultTanggalTerbit'
        ));
    }

    public function storeMateri(Request $request, int $id)
    {
        $kegiatan = KursusKegiatan::findOrFail($id);
        $data = $request->validate([
            'judul_materi' => 'required|string|max:150',
            'jam_pelajaran' => 'required|integer|min:0|max:500',
            'urutan' => 'nullable|integer|min:1',
        ]);

        KursusMateri::create([
            'kegiatan_id' => $kegiatan->id,
            'judul_materi' => $data['judul_materi'],
            'jam_pelajaran' => $data['jam_pelajaran'],
            'urutan' => $data['urutan'] ?? ($kegiatan->materis()->max('urutan') + 1),
        ]);

        return back()->with('success', 'Materi kursus ditambahkan.');
    }

    public function destroyMateri(int $id, int $materiId)
    {
        KursusMateri::where('kegiatan_id', $id)->where('id', $materiId)->delete();
        return back()->with('success', 'Materi kursus dihapus.');
    }

    public function storePengajar(Request $request, int $id, BunnyCDNService $bunny)
    {
        $kegiatan = KursusKegiatan::findOrFail($id);
        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'peran' => 'nullable|string|max:80',
            'hp' => 'nullable|string|max:32',
            'ttd_file' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
        ]);

        $ttdPath = null;
        if ($request->hasFile('ttd_file')) {
            $ttdPath = $bunny->upload($request->file('ttd_file'), 'uploads/kursus/ttd');
            if (!$ttdPath) {
                return back()->with('error', 'Gagal mengunggah gambar TTD ke BunnyCDN.');
            }
        }

        $narasumber = $kegiatan->narasumber ?? [];
        $narasumber[] = [
            'nama' => trim($data['nama']),
            'peran' => trim((string) ($data['peran'] ?: 'Staf Pengajar')),
            'hp' => trim((string) ($data['hp'] ?: '-')),
            'ttd_path' => $ttdPath,
        ];

        $kegiatan->narasumber = array_values($narasumber);
        $kegiatan->save();

        return back()->with('success', 'Staf pengajar berhasil ditambahkan.');
    }

    public function updatePengajar(Request $request, int $id, int $index, BunnyCDNService $bunny)
    {
        $kegiatan = KursusKegiatan::findOrFail($id);
        $narasumber = $kegiatan->narasumber ?? [];
        if (!isset($narasumber[$index])) {
            return back()->with('error', 'Data staf pengajar tidak ditemukan.');
        }

        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'peran' => 'nullable|string|max:80',
            'hp' => 'nullable|string|max:32',
            'ttd_file' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
        ]);

        $ttdPath = $narasumber[$index]['ttd_path'] ?? null;
        if ($request->hasFile('ttd_file')) {
            $uploaded = $bunny->upload($request->file('ttd_file'), 'uploads/kursus/ttd');
            if (!$uploaded) {
                return back()->with('error', 'Gagal mengunggah gambar TTD ke BunnyCDN.');
            }
            $ttdPath = $uploaded;
        }

        $narasumber[$index] = [
            'nama' => trim($data['nama']),
            'peran' => trim((string) ($data['peran'] ?: 'Staf Pengajar')),
            'hp' => trim((string) ($data['hp'] ?: '-')),
            'ttd_path' => $ttdPath,
        ];

        $kegiatan->narasumber = array_values($narasumber);
        $kegiatan->save();

        return back()->with('success', 'Data staf pengajar berhasil diperbarui.');
    }

    public function destroyPengajar(int $id, int $index)
    {
        $kegiatan = KursusKegiatan::findOrFail($id);
        $narasumber = $kegiatan->narasumber ?? [];
        if (isset($narasumber[$index])) {
            unset($narasumber[$index]);
            $kegiatan->narasumber = array_values($narasumber);
            $kegiatan->save();
        }

        return back()->with('success', 'Staf pengajar dihapus dari kegiatan.');
    }

    public function storePeserta(Request $request, int $id)
    {
        $kegiatan = KursusKegiatan::findOrFail($id);
        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'nik' => 'nullable|string|max:32',
            'no_hp' => 'nullable|string|max:32',
            'email' => 'nullable|email|max:150',
            'asal_daerah' => 'nullable|string|max:150',
            'jenis_kelamin' => 'nullable|in:L,P',
        ]);

        $this->upsertPesertaRow($kegiatan, $data);

        return back()->with('success', 'Peserta berhasil ditambahkan ke kegiatan kursus.');
    }

    public function storePesertaExisting(Request $request, int $id)
    {
        $kegiatan = KursusKegiatan::findOrFail($id);
        $data = $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'integer|exists:core_users,id',
        ]);

        $roleName = $kegiatan->bidang_kursus === 'WASIT' ? 'wasit' : 'pelatih';
        $role = Role::where('name', $roleName)->first();
        $added = 0;

        foreach ($data['user_ids'] as $userId) {
            $user = User::with(['profile'])->find($userId);
            if (!$user) {
                continue;
            }
            if ($role) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }

            $asalDaerah = $kegiatan->bidang_kursus === 'WASIT'
                ? Wasit::with('pengprov')->where('user_id', $user->id)->first()?->pengprov?->nama_pengprov
                : Pelatih::with('pengprov')->where('user_id', $user->id)->first()?->pengprov?->nama_pengprov;

            KursusPeserta::updateOrCreate(
                [
                    'kegiatan_id' => $kegiatan->id,
                    'user_id' => $user->id,
                ],
                [
                    'activation_token' => KursusPeserta::where('kegiatan_id', $kegiatan->id)->where('user_id', $user->id)->value('activation_token') ?: Str::random(40),
                    'asal_daerah' => $asalDaerah,
                    'nik_import' => $user->profile?->nik,
                    'no_hp_import' => $user->phone,
                    'email_import' => $user->email,
                    'status_pembayaran' => 'LUNAS',
                ]
            );
            $added++;
        }

        return back()->with('success', "{$added} personil eksisting berhasil ditambahkan ke kegiatan kursus tanpa membuat akun duplikat.");
    }

    public function importCsv(Request $request, int $id)
    {
        $kegiatan = KursusKegiatan::findOrFail($id);
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $imported = 0;

        DB::beginTransaction();
        try {
            if (($handle = fopen($path, 'r')) !== false) {
                $header = fgetcsv($handle);
                $cols = array_map(fn ($h) => Str::lower(trim((string) $h)), $header ?: []);

                while (($row = fgetcsv($handle)) !== false) {
                    if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                        continue;
                    }
                    $assoc = [];
                    foreach ($cols as $idx => $colName) {
                        $assoc[$colName] = $row[$idx] ?? null;
                    }

                    $nama = trim((string) ($assoc['nama'] ?? $assoc['nama peserta'] ?? $assoc['nama lengkap'] ?? ($row[1] ?? '')));
                    if ($nama === '') {
                        continue;
                    }

                    $jkRaw = Str::upper((string) ($assoc['jenis kelamin'] ?? $assoc['pria/ wanita'] ?? ($row[4] ?? '')));
                    $jk = Str::contains($jkRaw, ['PEREMPUAN', 'WANITA', 'P']) && !Str::contains($jkRaw, ['PRIA']) ? 'P' : 'L';

                    $this->upsertPesertaRow($kegiatan, [
                        'nama' => $nama,
                        'nik' => $assoc['nik'] ?? ($row[2] ?? null),
                        'asal_daerah' => $assoc['daerah'] ?? $assoc['asal daerah'] ?? ($row[3] ?? null),
                        'jenis_kelamin' => $jk,
                        'no_hp' => $assoc['hp'] ?? $assoc['no.hp'] ?? $assoc['no hp'] ?? ($row[5] ?? null),
                        'email' => $assoc['email'] ?? ($row[6] ?? null),
                    ]);
                    $imported++;
                }
                fclose($handle);
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal import CSV: ' . $e->getMessage());
        }

        return back()->with('success', "Berhasil mengimpor {$imported} peserta ke kegiatan kursus.");
    }

    public function updateKelulusan(Request $request, int $id, int $pesertaId)
    {
        $peserta = KursusPeserta::where('kegiatan_id', $id)->findOrFail($pesertaId);
        $data = $request->validate([
            'status_kelulusan' => 'required|in:PENDING,LULUS,TIDAK_LULUS',
            'nilai_akhir' => 'nullable|numeric|min:0|max:100',
            'catatan' => 'nullable|string|max:500',
        ]);

        $peserta->update($data);

        return back()->with('success', 'Status kelulusan peserta diperbarui.');
    }

    public function bulkKelulusan(Request $request, int $id)
    {
        $request->validate([
            'status_kelulusan' => 'required|in:PENDING,LULUS,TIDAK_LULUS',
            'peserta_ids' => 'required|array|min:1',
        ]);

        KursusPeserta::where('kegiatan_id', $id)
            ->whereIn('id', $request->peserta_ids)
            ->update(['status_kelulusan' => $request->status_kelulusan]);

        return back()->with('success', 'Status kelulusan massal berhasil diperbarui.');
    }

    public function sendWaLink(int $id, int $pesertaId)
    {
        $kegiatan = KursusKegiatan::findOrFail($id);
        $peserta = KursusPeserta::with('user')->where('kegiatan_id', $id)->findOrFail($pesertaId);

        if (!$peserta->activation_token) {
            $peserta->activation_token = Str::random(40);
        }
        $peserta->wa_sent_at = now();
        $peserta->save();

        $waNumber = $peserta->whatsapp_number;
        $activationUrl = route('sertifikasi.aktivasi', ['token' => $peserta->activation_token]);
        $nama = $peserta->user?->name ?: 'Peserta';

        $message = "Salam Olahraga, *{$nama}*.\n\n"
            . "Anda terdaftar pada kegiatan *{$kegiatan->nama_kegiatan}* ({$kegiatan->kategori_label} - Tingkat {$kegiatan->level_tingkat}).\n\n"
            . "Silakan klik tautan berikut untuk mengaktifkan akun, melengkapi data KTP & pas foto 3x4, serta mengunduh sertifikat Anda di Platform PP. PBVSI:\n"
            . "{$activationUrl}\n\n"
            . "Terima kasih.\nPP. PBVSI";

        $waUrl = $waNumber
            ? 'https://wa.me/' . $waNumber . '?text=' . rawurlencode($message)
            : 'https://wa.me/?text=' . rawurlencode($message);

        return redirect()->away($waUrl);
    }

    /**
     * Perbarui email peserta (termasuk mengganti email placeholder @pending.pbvsi.or.id)
     */
    public function updatePesertaEmail(Request $request, int $id, int $pesertaId)
    {
        KursusKegiatan::findOrFail($id);
        $peserta = KursusPeserta::with('user')->where('kegiatan_id', $id)->findOrFail($pesertaId);
        $user = $peserta->user;

        $validated = $request->validate([
            'email' => [
                'required',
                'email',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (str_ends_with(strtolower(trim((string) $value)), '@pending.pbvsi.or.id')) {
                        $fail('Gunakan alamat email asli, bukan domain placeholder @pending.pbvsi.or.id.');
                    }
                },
                $user
                    ? Rule::unique('core_users', 'email')->ignore($user->id)
                    : Rule::unique('core_users', 'email'),
            ],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email tersebut sudah digunakan oleh akun lain.',
        ]);

        $newEmail = strtolower(trim($validated['email']));
        $oldEmail = $user?->email ?? $peserta->email_import;

        if ($user) {
            $user->email = $newEmail;
            $user->save();
        }

        $peserta->email_import = $newEmail;
        $peserta->save();

        AuditLogService::log(
            'kursus.peserta.update_email',
            "Admin memperbarui email peserta {$user?->name} dari {$oldEmail} menjadi {$newEmail}.",
            [
                'user' => $request->user(),
                'metadata' => [
                    'kegiatan_id' => $id,
                    'peserta_id' => $peserta->id,
                    'old_email' => $oldEmail,
                    'new_email' => $newEmail,
                ],
            ]
        );

        return back()->with('success', "Email {$user?->name} berhasil diperbarui menjadi {$newEmail}.");
    }

    /**
     * Kirim link aktivasi ke email satu peserta
     */
    public function sendEmailLink(int $id, int $pesertaId)
    {
        $kegiatan = KursusKegiatan::findOrFail($id);
        $peserta = KursusPeserta::with('user')->where('kegiatan_id', $id)->findOrFail($pesertaId);

        if (!$peserta->has_real_email) {
            return back()->with('error', 'Email peserta masih kosong atau menggunakan placeholder @pending.pbvsi.or.id. Silakan edit email terlebih dahulu.');
        }

        try {
            $this->dispatchActivationEmail($kegiatan, $peserta);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengirim email ke ' . $peserta->resolved_email . ': ' . $e->getMessage());
        }

        return back()->with('success', 'Email link aktivasi berhasil dikirim ke ' . $peserta->resolved_email . '.');
    }

    /**
     * Kirim link aktivasi secara massal (peserta terpilih, atau semua yang ber-email asli jika tidak ada yang dicentang)
     */
    public function bulkSendEmail(Request $request, int $id)
    {
        $kegiatan = KursusKegiatan::findOrFail($id);
        $selectedIds = array_filter((array) $request->input('peserta_ids', []));

        $query = KursusPeserta::with('user')->where('kegiatan_id', $id);
        if (!empty($selectedIds)) {
            $query->whereIn('id', $selectedIds);
        }

        $pesertas = $query->get();
        if ($pesertas->isEmpty()) {
            return back()->with('error', 'Tidak ada peserta yang ditemukan untuk dikirimi email.');
        }

        $sentCount = 0;
        $skippedPlaceholder = 0;
        $failed = [];

        foreach ($pesertas as $peserta) {
            if (!$peserta->has_real_email) {
                $skippedPlaceholder++;
                continue;
            }

            try {
                $this->dispatchActivationEmail($kegiatan, $peserta);
                $sentCount++;
            } catch (\Throwable $e) {
                $failed[] = ($peserta->user?->name ?: 'Peserta #' . $peserta->id) . ' (' . $e->getMessage() . ')';
            }
        }

        $summary = "Kirim email massal selesai: {$sentCount} terkirim, {$skippedPlaceholder} dilewati (email belum diisi / masih placeholder).";
        if (!empty($failed)) {
            $summary .= ' Gagal: ' . count($failed) . ' peserta.';
            return back()->with($sentCount > 0 ? 'warning' : 'error', $summary);
        }

        if ($sentCount === 0) {
            return back()->with('warning', $summary);
        }

        return back()->with('success', $summary);
    }

    protected function dispatchActivationEmail(KursusKegiatan $kegiatan, KursusPeserta $peserta): void
    {
        if (!$peserta->activation_token) {
            $peserta->activation_token = Str::random(40);
        }

        $activationUrl = route('sertifikasi.aktivasi', ['token' => $peserta->activation_token]);
        Mail::to($peserta->resolved_email)->send(new KursusActivationMail($kegiatan, $peserta, $activationUrl));

        $peserta->email_sent_at = now();
        $peserta->save();
    }

    public function previewPesertaPdf(int $id, int $pesertaId, SertifikatPdfService $pdfService)
    {
        $kegiatan = KursusKegiatan::with(['pengprov', 'materis', 'template'])->findOrFail($id);
        $peserta = KursusPeserta::with(['user.profile'])->where('kegiatan_id', $id)->findOrFail($pesertaId);
        $user = $peserta->user;

        $existing = $user
            ? SertifikatTerbit::with(['template', 'kegiatanKursus.materis', 'user'])
                ->where('kegiatan_kursus_id', $kegiatan->id)
                ->where('user_id', $user->id)
                ->first()
            : null;

        if ($existing) {
            return response($pdfService->outputPdf($existing, 'S'), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="Preview-' . $existing->nomor_sertifikat . '.pdf"',
            ]);
        }

        $tipe = $kegiatan->bidang_kursus === 'WASIT' ? 'WASIT' : 'PELATIH';
        $kodeDefault = $tipe === 'WASIT' ? 'KURSUS_WASIT_2026' : 'KURSUS_PELATIH_2026';
        $template = $kegiatan->template
            ?: SertifikatTemplate::where('kode_template', $kodeDefault)->first()
            ?: new SertifikatTemplate([
                'kode_template' => $kodeDefault,
                'nama_template' => 'Preview Sertifikat Kursus',
                'tipe_sertifikat' => $tipe === 'WASIT' ? 'KURSUS_WASIT' : 'KURSUS_PELATIH',
                'blade_view' => 'sertifikat.templates.kursus_2hal',
                'orientasi' => 'P',
            ]);

        $draft = new SertifikatTerbit([
            'template_id' => $template->id,
            'nomor_sertifikat' => 'DRAFT/PBVSI/' . substr($tipe, 0, 3) . '/' . date('Ym') . '/K' . $kegiatan->id . '/' . str_pad((string) $peserta->id, 5, '0', STR_PAD_LEFT),
            'uuid_verifikasi' => '00000000-0000-0000-0000-000000000000',
            'penerima_tipe' => $tipe,
            'user_id' => $user?->id,
            'kegiatan_kursus_id' => $kegiatan->id,
            'nama_penerima' => strtoupper($user?->name ?: 'NAMA PESERTA'),
            'asal_instansi_tim' => $peserta->asal_daerah ?: ($kegiatan->pengprov?->nama_pengprov ?: 'PP. PBVSI'),
            'provinsi_nama' => $peserta->asal_daerah,
            'jabatan_peran' => ($tipe === 'WASIT' ? 'Wasit ' : 'Pelatih ') . $kegiatan->kategori_label . ' Tingkat ' . $kegiatan->level_tingkat,
            'predikat' => 'LULUS',
            'tanggal_terbit' => now(),
            'status_aktif' => true,
        ]);
        $draft->setRelation('template', $template);
        $draft->setRelation('kegiatanKursus', $kegiatan);
        if ($user) {
            $draft->setRelation('user', $user);
        }

        return response($pdfService->outputPdf($draft, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Preview-Draft-' . Str::slug($draft->nama_penerima) . '.pdf"',
        ]);
    }

    public function generateCertificates(Request $request, int $id)
    {
        $kegiatan = KursusKegiatan::with('pengprov')->findOrFail($id);
        $request->validate([
            'tanggal_terbit' => 'required|date',
            'template_id' => 'nullable|exists:sertifikat_template,id',
        ]);

        $templateId = $request->template_id ?: $kegiatan->template_id;
        if (!$templateId) {
            $kodeDefault = $kegiatan->bidang_kursus === 'WASIT' ? 'KURSUS_WASIT_2026' : 'KURSUS_PELATIH_2026';
            $template = SertifikatTemplate::where('kode_template', $kodeDefault)->first()
                ?: SertifikatTemplate::where('blade_view', 'sertifikat.templates.kursus_2hal')
                    ->where('tipe_sertifikat', $kegiatan->bidang_kursus === 'WASIT' ? 'KURSUS_WASIT' : 'KURSUS_PELATIH')
                    ->where('is_active', true)
                    ->first();

            if (!$template) {
                $template = SertifikatTemplate::create([
                    'kode_template' => $kodeDefault,
                    'nama_template' => 'Template Resmi Sertifikat Kursus ' . ucfirst(strtolower($kegiatan->bidang_kursus)) . ' PBVSI (2 Halaman)',
                    'tipe_sertifikat' => $kegiatan->bidang_kursus === 'WASIT' ? 'KURSUS_WASIT' : 'KURSUS_PELATIH',
                    'blade_view' => 'sertifikat.templates.kursus_2hal',
                    'background_image_path' => 'assets/sertifikat/images/bg-sertifikat-kursus-pbvsi.jpg',
                    'orientasi' => 'P',
                    'asset_ttd_kiri' => 'assets/sertifikat/images/ttd.p.imam.png',
                    'asset_ttd_kanan' => 'assets/sertifikat/images/ttd/ttd-adang-ginanjar.png',
                    'is_active' => true,
                ]);
            }
            $templateId = $template->id;
        }

        if ((int) $kegiatan->template_id !== (int) $templateId) {
            $kegiatan->update(['template_id' => $templateId]);
        }

        $selectedIds = $request->input('peserta_ids', []);
        $pesertas = KursusPeserta::with(['user.profile'])
            ->where('kegiatan_id', $kegiatan->id)
            ->where('status_kelulusan', 'LULUS')
            ->when(!empty($selectedIds), fn ($q) => $q->whereIn('id', $selectedIds))
            ->get();

        if ($pesertas->isEmpty()) {
            return back()->with('error', 'Tidak ada peserta berstatus LULUS untuk diterbitkan sertifikatnya.');
        }

        $created = 0;
        $updated = 0;

        DB::beginTransaction();
        try {
            foreach ($pesertas as $peserta) {
                $user = $peserta->user;
                if (!$user) {
                    continue;
                }

                $tipe = $kegiatan->bidang_kursus === 'WASIT' ? 'WASIT' : 'PELATIH';
                $penerimaId = null;

                if ($tipe === 'WASIT') {
                    $wasit = Wasit::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'pengprov_id' => $kegiatan->pengprov_id,
                            'kategori_wasit' => $kegiatan->kategori_bidang,
                            'tingkat_wasit' => $kegiatan->level_tingkat,
                            'status_aktif' => true,
                        ]
                    );
                    $penerimaId = $wasit->id;
                } else {
                    $pelatih = Pelatih::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'pengprov_id' => $kegiatan->pengprov_id,
                            'tingkat_pelatih' => $kegiatan->level_tingkat,
                            'status_aktif' => true,
                        ]
                    );
                    $penerimaId = $pelatih->id;
                }

                $existing = SertifikatTerbit::where('kegiatan_kursus_id', $kegiatan->id)
                    ->where('user_id', $user->id)
                    ->first();

                $payload = [
                    'template_id' => $templateId,
                    'penerima_tipe' => $tipe,
                    'penerima_id' => $penerimaId,
                    'user_id' => $user->id,
                    'kegiatan_kursus_id' => $kegiatan->id,
                    'nama_penerima' => strtoupper($user->name),
                    'asal_instansi_tim' => $peserta->asal_daerah ?: ($kegiatan->pengprov?->nama_pengprov ?: 'PP. PBVSI'),
                    'provinsi_nama' => $peserta->asal_daerah,
                    'jabatan_peran' => ($tipe === 'WASIT' ? 'Wasit ' : 'Pelatih ') . $kegiatan->kategori_label . ' Tingkat ' . $kegiatan->level_tingkat,
                    'predikat' => 'LULUS',
                    'tanggal_terbit' => $request->tanggal_terbit,
                    'status_aktif' => true,
                ];

                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    $payload['uuid_verifikasi'] = (string) Str::uuid();
                    $payload['nomor_sertifikat'] = $this->generateKursusCertNumber($tipe, $kegiatan->id);
                    SertifikatTerbit::create($payload);
                    $created++;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menerbitkan sertifikat: ' . $e->getMessage());
        }

        return back()->with('success', "Sertifikat kursus diproses: {$created} diterbitkan baru, {$updated} diperbarui.");
    }

    protected function generateKursusCertNumber(string $tipe, int $kegiatanId): string
    {
        $prefix = 'PBVSI/' . strtoupper(substr($tipe, 0, 3)) . '/' . date('Ym') . '/K' . $kegiatanId;
        $seq = SertifikatTerbit::where('nomor_sertifikat', 'like', $prefix . '/%')->count() + 1;

        do {
            $candidate = $prefix . '/' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            $exists = SertifikatTerbit::where('nomor_sertifikat', $candidate)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }

    protected function upsertPesertaRow(KursusKegiatan $kegiatan, array $row): KursusPeserta
    {
        $nama = trim($row['nama']);
        $nikClean = preg_replace('/[^0-9]/', '', (string) ($row['nik'] ?? ''));
        $hpClean = trim((string) ($row['no_hp'] ?? ''));
        $emailRaw = trim((string) ($row['email'] ?? ''));
        $emailValid = filter_var($emailRaw, FILTER_VALIDATE_EMAIL) ? strtolower($emailRaw) : null;

        $roleName = $kegiatan->bidang_kursus === 'WASIT' ? 'wasit' : 'pelatih';
        $role = Role::where('name', $roleName)->first();

        $user = null;
        if ($nikClean !== '') {
            $user = UserProfile::where('nik', $nikClean)->first()?->user;
        }
        if (!$user && $emailValid) {
            $user = User::where('email', $emailValid)->first();
        }
        if (!$user && $hpClean !== '') {
            $hpDigits = preg_replace('/[^0-9]/', '', $hpClean);
            if (strlen($hpDigits) >= 9) {
                $hpSuffix = substr($hpDigits, -9);
                $user = User::whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '.', '') LIKE ?", ['%' . $hpSuffix])->first();
            }
        }

        if ($user && $role) {
            $user->roles()->syncWithoutDetaching([$role->id]);
        }

        if (!$user) {
            $baseSlug = Str::slug(Str::limit($nama, 24, ''), '.');
            $username = $roleName . '.' . $baseSlug . '.' . substr(md5($nama . $nikClean . $kegiatan->id), 0, 4);
            $userEmail = $emailValid && !User::where('email', $emailValid)->exists()
                ? $emailValid
                : ($username . '@pending.pbvsi.or.id');

            $user = User::create([
                'uuid' => (string) Str::uuid(),
                'name' => $nama,
                'username' => $username,
                'email' => $userEmail,
                'phone' => $hpClean ?: null,
                'password' => Hash::make(Str::random(16)),
                'is_active' => true,
            ]);

            if ($role) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }
        }

        $profile = UserProfile::firstOrNew(['user_id' => $user->id]);
        if (empty($profile->nik) && $nikClean !== '') {
            $profile->nik = $nikClean;
        }
        if (empty($profile->jenis_kelamin) && !empty($row['jenis_kelamin'])) {
            $profile->jenis_kelamin = $row['jenis_kelamin'];
        }
        if (empty($profile->verification_status)) {
            $profile->verification_status = 'PENDING';
        }
        $profile->save();

        if ($kegiatan->bidang_kursus === 'WASIT') {
            Wasit::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'pengprov_id' => $kegiatan->pengprov_id,
                    'kategori_wasit' => $kegiatan->kategori_bidang,
                    'tingkat_wasit' => $kegiatan->level_tingkat,
                    'status_aktif' => true,
                ]
            );
        } else {
            Pelatih::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'pengprov_id' => $kegiatan->pengprov_id,
                    'tingkat_pelatih' => $kegiatan->level_tingkat,
                    'status_aktif' => true,
                ]
            );
        }

        return KursusPeserta::updateOrCreate(
            [
                'kegiatan_id' => $kegiatan->id,
                'user_id' => $user->id,
            ],
            [
                'activation_token' => KursusPeserta::where('kegiatan_id', $kegiatan->id)->where('user_id', $user->id)->value('activation_token') ?: Str::random(40),
                'asal_daerah' => $row['asal_daerah'] ?? null,
                'nik_import' => $nikClean ?: ($row['nik'] ?? null),
                'no_hp_import' => $hpClean ?: null,
                'email_import' => $emailRaw ?: null,
                'status_pembayaran' => 'LUNAS',
            ]
        );
    }

    protected function validateKegiatan(Request $request): array
    {
        $data = $request->validate([
            'nama_kegiatan' => 'required|string|max:200',
            'bidang_kursus' => 'required|in:WASIT,PELATIH',
            'kategori_bidang' => 'required|in:INDOOR,VOLI_PANTAI',
            'level_tingkat' => 'required|string|max:50',
            'pengprov_id' => 'nullable|exists:org_pengprov,id',
            'lokasi_kursus' => 'nullable|string|max:500',
            'zona_daerah' => 'nullable|string|max:100',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date',
            'tanggal_label' => 'nullable|string|max:100',
            'biaya_pendaftaran' => 'nullable|numeric|min:0',
            'status_kegiatan' => 'required|in:TERJADWAL,BERJALAN,SELESAI,BATAL',
            'template_id' => 'nullable|exists:sertifikat_template,id',
            'ketua_umum_nama' => 'nullable|string|max:150',
            'ketua_umum_jabatan' => 'nullable|string|max:150',
            'ketua_binpres_nama' => 'nullable|string|max:150',
            'ketua_binpres_jabatan' => 'nullable|string|max:150',
            'narasumber_text' => 'nullable|string|max:1000',
        ]);

        if (!empty($data['narasumber_text'])) {
            $lines = preg_split('/\r\n|\r|\n/', trim($data['narasumber_text']));
            $narasumber = [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $parts = array_map('trim', explode('|', $line));
                $narasumber[] = [
                    'nama' => $parts[0],
                    'peran' => $parts[1] ?? 'Staf Pengajar',
                    'hp' => $parts[2] ?? '-',
                ];
            }
            $data['narasumber'] = $narasumber;
        }
        unset($data['narasumber_text']);

        $data['biaya_pendaftaran'] = $data['biaya_pendaftaran'] ?? 0;

        return $data;
    }

    protected function seedDefaultMateri(KursusKegiatan $kegiatan): void
    {
        $materis = $kegiatan->bidang_kursus === 'WASIT'
            ? [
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
            ]
            : [
                ['Teori Teknik Dasar Bolavoli', 4],
                ['Praktek Teknik Dasar Bolavoli', 8],
                ['Metode Latihan Bolavoli/Drilling', 24],
                ['Teori Taktik & Strategi', 6],
                ['Praktek Taktik & Strategi', 4],
                ['Teknik Lanjutan', 4],
                ['Penyusunan Program Latihan', 8],
                ['Pembinaan Kondisi Fisik', 8],
                ['Tes Pengukuran Fisik & Ketrampilan Bolavoli', 3],
                ['Administrasi & Organisasi Pertandingan', 4],
                ['Statistik Bolavoli', 2],
                ['Peraturan Permainan & Perwasitan', 8],
                ['Psikologi Olahraga', 2],
                ['Gizi Olahraga', 2],
                ['Perawatan Cidera Olahraga', 2],
                ['Sejarah & Perkembangan Bolavoli', 2],
                ['Organisasi PBVSI & FIVB', 1],
                ['Peraturan Mutasi Pemain', 1],
                ['Kode Etik Pelatih', 2],
                ['Bolavoli Mini', 4],
                ['Bolavoli Pasir', 4],
                ['Motor Learning', 2],
                ['Diskusi', 4],
                ['Ujian Teori & Praktek', 12],
            ];

        foreach ($materis as $idx => [$judul, $jam]) {
            KursusMateri::create([
                'kegiatan_id' => $kegiatan->id,
                'judul_materi' => $judul,
                'jam_pelajaran' => $jam,
                'urutan' => $idx + 1,
            ]);
        }
    }

    /**
     * Reset status aktivasi & verifikasi peserta untuk kebutuhan testing siklus ulang.
     * Hanya dapat diakses oleh superadmin atau user dengan izin 'kursus.reset_user'.
     */
    public function resetPeserta(int $id, int $pesertaId)
    {
        $actor = auth()->user();
        abort_unless(
            $actor && ($actor->hasRole('superadmin') || $actor->can('kursus.reset_user')),
            403,
            'Anda tidak memiliki akses untuk mereset peserta.'
        );

        $peserta = KursusPeserta::with(['user.profile', 'kegiatan'])
            ->where('kegiatan_id', $id)
            ->findOrFail($pesertaId);

        $peserta->claimed_at = null;
        if (!$peserta->activation_token) {
            $peserta->activation_token = Str::random(40);
        }
        $peserta->save();

        if ($peserta->user) {
            $user = $peserta->user;
            $user->is_active = false;
            $user->email_verified_at = null;
            $user->password = Hash::make(Str::random(32));
            if ($peserta->no_hp_import) {
                $user->phone = $peserta->no_hp_import;
            }
            $user->save();

            if ($user->profile) {
                $user->profile->verification_status = 'UNVERIFIED';
                $user->profile->save();
            }

            AuditLogService::log(
                'kursus.peserta_reset',
                "Admin {$actor->name} mereset status aktivasi & verifikasi peserta {$user->name} pada {$peserta->kegiatan?->nama_kegiatan}.",
                ['user' => $user]
            );
        }

        return redirect()
            ->route('kursus.admin.show', $id)
            ->with('success', 'Status aktivasi & verifikasi peserta berhasil di-reset. Tautan aktivasi dapat digunakan kembali.');
    }
}
