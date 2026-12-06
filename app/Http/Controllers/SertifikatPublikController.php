<?php

namespace App\Http\Controllers;

use App\Models\Edisi;
use App\Models\SertifikatTerbit;
use App\Services\Sertifikat\LegacyCertCrypto;
use App\Services\Sertifikat\SertifikatPdfService;
use Illuminate\Http\Request;

class SertifikatPublikController extends Controller
{
    public function index(Request $request)
    {
        $isEmbed = $request->boolean('embed');
        $q = trim((string) $request->get('q', ''));
        $tahun = $request->get('tahun');

        $edisis = Edisi::with('turnamen')
            ->where('show_sertifikat_publik', true)
            ->withCount(['sertifikatTerbit' => fn ($query) => $query->where('status_aktif', true)
                ->where(function ($q) {
                    $q->whereNull('peserta_tim_id')
                      ->orWhereHas('pesertaTim', fn ($pt) => $pt->where('is_active', true));
                })])
            ->when($q !== '', fn ($query) => $query->where('nama_edisi', 'like', "%{$q}%"))
            ->when($tahun, fn ($query) => $query->where('tahun', $tahun))
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get();

        $tahunList = Edisi::where('show_sertifikat_publik', true)
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun');

        return view('sertifikat.publik.index', compact('edisis', 'tahunList', 'isEmbed', 'q', 'tahun'));
    }

    public function show(Request $request, string $slug)
    {
        $isEmbed = $request->boolean('embed');
        $edisi = Edisi::with('turnamen')
            ->where('slug_edisi', $slug)
            ->where('show_sertifikat_publik', true)
            ->firstOrFail();

        $timList = SertifikatTerbit::where('edisi_id', $edisi->id)
            ->where('status_aktif', true)
            ->where(function ($q) {
                $q->whereNull('peserta_tim_id')
                  ->orWhereHas('pesertaTim', fn ($pt) => $pt->where('is_active', true));
            })
            ->whereNotNull('asal_instansi_tim')
            ->where('asal_instansi_tim', '!=', '')
            ->select('asal_instansi_tim', 'equipe')
            ->distinct()
            ->orderBy('asal_instansi_tim')
            ->get();

        $tipeList = SertifikatTerbit::where('edisi_id', $edisi->id)
            ->where('status_aktif', true)
            ->where(function ($q) {
                $q->whereNull('peserta_tim_id')
                  ->orWhereHas('pesertaTim', fn ($pt) => $pt->where('is_active', true));
            })
            ->select('penerima_tipe')
            ->distinct()
            ->orderBy('penerima_tipe')
            ->pluck('penerima_tipe');

        $query = SertifikatTerbit::where('edisi_id', $edisi->id)
            ->where('status_aktif', true)
            ->where(function ($q) {
                $q->whereNull('peserta_tim_id')
                  ->orWhereHas('pesertaTim', fn ($pt) => $pt->where('is_active', true));
            });

        if ($request->filled('tim')) {
            $query->where('asal_instansi_tim', $request->tim);
        }
        if ($request->filled('tipe')) {
            $query->where('penerima_tipe', $request->tipe);
        }
        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($sub) use ($search) {
                $sub->where('nama_penerima', 'like', "%{$search}%")
                    ->orWhere('asal_instansi_tim', 'like', "%{$search}%")
                    ->orWhere('jabatan_peran', 'like', "%{$search}%")
                    ->orWhere('nomor_sertifikat', 'like', "%{$search}%");
            });
        }

        $sertifikats = $query->orderBy('asal_instansi_tim')
            ->orderBy('penerima_tipe')
            ->orderBy('nama_penerima')
            ->paginate(30)
            ->withQueryString();

        return view('sertifikat.publik.show', compact('edisi', 'timList', 'tipeList', 'sertifikats', 'isEmbed'));
    }

    public function download(string $token, SertifikatPdfService $pdfService)
    {
        $cert = SertifikatTerbit::with(['template', 'edisi.turnamen'])
            ->where('status_aktif', true)
            ->where('uuid_verifikasi', $token)
            ->first();

        if (!$cert) {
            $legacyId = LegacyCertCrypto::deurl($token);
            if ($legacyId) {
                $cert = SertifikatTerbit::with(['template', 'edisi.turnamen'])
                    ->where('status_aktif', true)
                    ->where('legacy_id', $legacyId)
                    ->first();
            }
        }

        abort_if(!$cert, 404, 'Sertifikat tidak ditemukan atau tidak aktif.');

        return response($pdfService->outputPdf($cert, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Sertifikat-' . $cert->uuid_verifikasi . '.pdf"',
        ]);
    }

    public function validasi(Request $request, ?string $uuid = null)
    {
        $cert = null;
        $rawParam = $uuid ?: $request->query('id');

        if ($uuid) {
            $cert = SertifikatTerbit::with(['template', 'edisi.turnamen'])
                ->where('uuid_verifikasi', $uuid)
                ->first();
        } elseif ($request->filled('id')) {
            $decrypted = LegacyCertCrypto::deurl($request->query('id'));
            if ($decrypted) {
                $cert = SertifikatTerbit::with(['template', 'edisi.turnamen'])
                    ->where('legacy_id', $decrypted)
                    ->first();
            }
            if (!$cert) {
                $cert = SertifikatTerbit::with(['template', 'edisi.turnamen'])
                    ->where('uuid_verifikasi', $request->query('id'))
                    ->first();
            }
        }

        return view('sertifikat.publik.validasi', [
            'sertifikat' => $cert,
            'rawParam' => $rawParam,
        ]);
    }

    // =========================================================================
    // PUBLIC REST API UNTUK WORDPRESS (pbvsi.or.id)
    // =========================================================================

    public function apiEdisi(Request $request)
    {
        $edisis = Edisi::with('turnamen')
            ->where('show_sertifikat_publik', true)
            ->withCount(['sertifikatTerbit' => fn ($q) => $q->where('status_aktif', true)
                ->where(function ($sub) {
                    $sub->whereNull('peserta_tim_id')
                        ->orWhereHas('pesertaTim', fn ($pt) => $pt->where('is_active', true));
                })])
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($ed) => [
                'id' => $ed->id,
                'slug' => $ed->slug_edisi,
                'nama_edisi' => $ed->nama_edisi,
                'tahun' => $ed->tahun,
                'kota' => $ed->kota_tuan_rumah,
                'logo_url' => $ed->logo_sertifikat_path ? asset($ed->logo_sertifikat_path) : asset('assets/sertifikat/logo/logo-pbvsi.png'),
                'total_sertifikat' => $ed->sertifikat_terbit_count,
                'detail_url' => route('sertifikat.publik.show', $ed->slug_edisi),
            ]);

        return response()->json(['status' => 'ok', 'data' => $edisis])
            ->header('Access-Control-Allow-Origin', '*');
    }

    public function apiSertifikat(Request $request, string $slug)
    {
        $edisi = Edisi::where('slug_edisi', $slug)
            ->where('show_sertifikat_publik', true)
            ->firstOrFail();

        $timList = SertifikatTerbit::where('edisi_id', $edisi->id)
            ->where('status_aktif', true)
            ->where(function ($q) {
                $q->whereNull('peserta_tim_id')
                  ->orWhereHas('pesertaTim', fn ($pt) => $pt->where('is_active', true));
            })
            ->whereNotNull('asal_instansi_tim')
            ->where('asal_instansi_tim', '!=', '')
            ->whereIn('penerima_tipe', ['PEMAIN', 'PELATIH', 'OFFICIAL', 'TIM'])
            ->select('asal_instansi_tim', 'equipe')
            ->distinct()
            ->orderBy('equipe')
            ->orderBy('asal_instansi_tim')
            ->get()
            ->map(fn ($t) => [
                'nama_tim' => $t->asal_instansi_tim,
                'equipe' => $t->equipe,
                'label' => trim(($t->equipe ? $t->equipe . ' - ' : '') . $t->asal_instansi_tim),
            ])
            ->values();

        $tipeList = SertifikatTerbit::where('edisi_id', $edisi->id)
            ->where('status_aktif', true)
            ->where(function ($q) {
                $q->whereNull('peserta_tim_id')
                  ->orWhereHas('pesertaTim', fn ($pt) => $pt->where('is_active', true));
            })
            ->select('penerima_tipe')
            ->distinct()
            ->orderBy('penerima_tipe')
            ->pluck('penerima_tipe')
            ->values();

        $query = SertifikatTerbit::where('edisi_id', $edisi->id)
            ->where('status_aktif', true)
            ->where(function ($q) {
                $q->whereNull('peserta_tim_id')
                  ->orWhereHas('pesertaTim', fn ($pt) => $pt->where('is_active', true));
            });

        if ($request->filled('tipe')) {
            $query->where('penerima_tipe', strtoupper($request->tipe));
        }
        if ($request->filled('tim')) {
            $query->where('asal_instansi_tim', $request->tim);
        }
        if ($request->filled('equipe')) {
            $query->where('equipe', strtoupper($request->equipe));
        }
        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($sub) use ($search) {
                $sub->where('nama_penerima', 'like', "%{$search}%")
                    ->orWhere('asal_instansi_tim', 'like', "%{$search}%")
                    ->orWhere('jabatan_peran', 'like', "%{$search}%")
                    ->orWhere('nomor_sertifikat', 'like', "%{$search}%");
            });
        }

        $perPage = min(200, max(10, (int) $request->get('per_page', 50)));
        $items = $query->orderBy('penerima_tipe')
            ->orderBy('asal_instansi_tim')
            ->orderBy('nama_penerima')
            ->paginate($perPage);

        $data = collect($items->items())->map(fn ($s) => [
            'uuid' => $s->uuid_verifikasi,
            'nomor_sertifikat' => $s->nomor_sertifikat,
            'nama_penerima' => $s->nama_penerima,
            'penerima_tipe' => $s->penerima_tipe,
            'jabatan_peran' => $s->jabatan_peran,
            'asal_instansi_tim' => $s->asal_instansi_tim,
            'provinsi' => $s->provinsi_nama,
            'equipe' => $s->equipe,
            'predikat' => $s->predikat,
            'tanggal_terbit' => $s->tanggal_terbit?->format('Y-m-d'),
            'download_url' => route('sertifikat.publik.download', $s->uuid_verifikasi),
            'validasi_url' => route('sertifikat.validasi.uuid', $s->uuid_verifikasi),
        ]);

        return response()->json([
            'status' => 'ok',
            'edisi' => [
                'slug' => $edisi->slug_edisi,
                'nama_edisi' => $edisi->nama_edisi,
                'tahun' => $edisi->tahun,
                'kota' => $edisi->kota_tuan_rumah,
                'logo_url' => $edisi->logo_sertifikat_path ? asset($edisi->logo_sertifikat_path) : asset('assets/sertifikat/logo/logo-pbvsi.png'),
            ],
            'tim_list' => $timList,
            'tipe_list' => $tipeList,
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'total' => $items->total(),
            ],
            'data' => $data,
        ])->header('Access-Control-Allow-Origin', '*');
    }
}
