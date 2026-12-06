<?php

namespace App\Http\Controllers;

use App\Models\Edisi;
use App\Models\Official;
use App\Models\OfficialTim;
use App\Models\Pelatih;
use App\Models\Roster;
use App\Models\SertifikatTemplate;
use App\Models\SertifikatTerbit;
use App\Models\Wasit;
use App\Services\Sertifikat\SertifikatPdfService;
use App\Services\Sertifikat\SertifikatQrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SertifikatAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = SertifikatTerbit::with(['template', 'edisi.turnamen']);

        if ($request->filled('edisi_id')) {
            $query->where('edisi_id', $request->edisi_id);
        }
        if ($request->filled('penerima_tipe')) {
            $query->where('penerima_tipe', $request->penerima_tipe);
        }
        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_penerima', 'like', "%{$q}%")
                    ->orWhere('nomor_sertifikat', 'like', "%{$q}%")
                    ->orWhere('asal_instansi_tim', 'like', "%{$q}%")
                    ->orWhere('jabatan_peran', 'like', "%{$q}%");
            });
        }

        $sertifikats = $query->orderByDesc('id')->paginate(25)->withQueryString();
        $edisis = Edisi::with('turnamen')->orderByDesc('tahun')->orderBy('nama_edisi')->get();
        $templates = SertifikatTemplate::where('is_active', true)->orderBy('nama_template')->get();
        $timList = SertifikatTerbit::select('edisi_id', 'asal_instansi_tim', 'equipe', 'peserta_tim_id')
            ->whereNotNull('asal_instansi_tim')
            ->where('asal_instansi_tim', '!=', '')
            ->distinct()
            ->orderBy('asal_instansi_tim')
            ->get();

        $stats = [
            'total' => SertifikatTerbit::count(),
            'pemain' => SertifikatTerbit::where('penerima_tipe', 'PEMAIN')->count(),
            'pelatih' => SertifikatTerbit::where('penerima_tipe', 'PELATIH')->count(),
            'wasit' => SertifikatTerbit::where('penerima_tipe', 'WASIT')->count(),
            'official_panitia' => SertifikatTerbit::whereIn('penerima_tipe', ['OFFICIAL', 'PANITIA', 'LAINNYA'])->count(),
        ];

        return view('sertifikat.admin.index', compact('sertifikats', 'edisis', 'templates', 'stats', 'timList'));
    }

    public function create(Request $request)
    {
        $edisis = Edisi::with('turnamen')->orderByDesc('tahun')->orderBy('nama_edisi')->get();
        $templates = SertifikatTemplate::where('is_active', true)->orderBy('nama_template')->get();
        $timList = SertifikatTerbit::select('edisi_id', 'asal_instansi_tim', 'equipe', 'peserta_tim_id')
            ->whereNotNull('asal_instansi_tim')
            ->where('asal_instansi_tim', '!=', '')
            ->distinct()
            ->orderBy('asal_instansi_tim')
            ->get();
        $wasits = Wasit::with('user')->where('status_aktif', true)->get();
        $pelatihs = Pelatih::with('user')->where('status_aktif', true)->get();
        $officials = Official::where('status_aktif', true)->orderBy('nama_lengkap')->get();

        return view('sertifikat.admin.generate', compact('edisis', 'templates', 'wasits', 'pelatihs', 'officials'));
    }

    public function storeGenerate(Request $request)
    {
        $request->validate([
            'mode' => 'required|in:roster_pemain,official_tim,master_wasit,master_pelatih,manual_batch',
            'template_id' => 'required|exists:sertifikat_template,id',
            'tanggal_terbit' => 'required|date',
        ]);

        $template = SertifikatTemplate::findOrFail($request->template_id);
        $edisiId = $request->edisi_id ?: $template->edisi_id;
        $predikatDefault = strtoupper(trim($request->predikat ?: 'PESERTA'));
        $tanggalTerbit = $request->tanggal_terbit;
        $created = 0;
        $updated = 0;

        DB::beginTransaction();
        try {
            if ($request->mode === 'roster_pemain') {
                $request->validate(['edisi_id' => 'required|exists:trn_edisi,id']);
                $rosters = Roster::with(['pemain', 'pesertaTim.pengprov.provinsi'])
                    ->whereHas('pesertaTim', fn ($q) => $q->where('edisi_id', $request->edisi_id))
                    ->when($request->filled('peserta_tim_id'), fn ($q) => $q->where('peserta_tim_id', $request->peserta_tim_id))
                    ->get();

                foreach ($rosters as $r) {
                    if (!$r->pemain) {
                        continue;
                    }
                    $res = $this->upsertCertificate([
                        'template_id' => $template->id,
                        'penerima_tipe' => 'PEMAIN',
                        'penerima_id' => $r->pemain_id,
                        'user_id' => $r->pemain->user_id,
                        'edisi_id' => $request->edisi_id,
                        'peserta_tim_id' => $r->peserta_tim_id,
                        'nama_penerima' => strtoupper($r->pemain->nama_lengkap),
                        'asal_instansi_tim' => $r->pesertaTim?->nama_tim,
                        'provinsi_nama' => $r->pesertaTim?->pengprov?->provinsi?->nama_provinsi,
                        'equipe' => $r->pesertaTim?->kategori_gender,
                        'jabatan_peran' => 'Pemain',
                        'predikat' => $predikatDefault,
                        'tanggal_terbit' => $tanggalTerbit,
                    ]);
                    $res === 'created' ? $created++ : $updated++;
                }
            } elseif ($request->mode === 'official_tim') {
                $request->validate(['edisi_id' => 'required|exists:trn_edisi,id']);
                $officialTims = OfficialTim::with(['pesertaTim.pengprov.provinsi'])
                    ->whereHas('pesertaTim', fn ($q) => $q->where('edisi_id', $request->edisi_id))
                    ->when($request->filled('peserta_tim_id'), fn ($q) => $q->where('peserta_tim_id', $request->peserta_tim_id))
                    ->get();

                foreach ($officialTims as $o) {
                    $isPelatih = str_contains(strtoupper($o->jabatan ?? ''), 'COACH');
                    $tipe = $isPelatih ? 'PELATIH' : 'OFFICIAL';
                    $jabatanLabel = ucwords(strtolower(str_replace('_', ' ', $o->jabatan ?? 'Official')));

                    $res = $this->upsertCertificate([
                        'template_id' => $template->id,
                        'penerima_tipe' => $tipe,
                        'penerima_id' => $o->id,
                        'user_id' => $o->user_id,
                        'edisi_id' => $request->edisi_id,
                        'peserta_tim_id' => $o->peserta_tim_id,
                        'nama_penerima' => strtoupper($o->nama_lengkap),
                        'asal_instansi_tim' => $o->pesertaTim?->nama_tim,
                        'provinsi_nama' => $o->pesertaTim?->pengprov?->provinsi?->nama_provinsi,
                        'equipe' => $o->pesertaTim?->kategori_gender,
                        'jabatan_peran' => $jabatanLabel,
                        'predikat' => $predikatDefault,
                        'tanggal_terbit' => $tanggalTerbit,
                    ]);
                    $res === 'created' ? $created++ : $updated++;
                }
            } elseif ($request->mode === 'master_wasit') {
                $ids = $request->input('selected_ids', []);
                $wasits = Wasit::with(['user', 'pengprov.provinsi'])->whereIn('id', $ids)->get();
                foreach ($wasits as $w) {
                    $nama = $w->user?->name ?: ('Wasit #' . $w->id);
                    $res = $this->upsertCertificate([
                        'template_id' => $template->id,
                        'penerima_tipe' => 'WASIT',
                        'penerima_id' => $w->id,
                        'user_id' => $w->user_id,
                        'edisi_id' => $edisiId,
                        'nama_penerima' => strtoupper($nama),
                        'asal_instansi_tim' => $w->pengprov?->nama_pengprov ?: 'PP. PBVSI',
                        'provinsi_nama' => $w->pengprov?->provinsi?->nama_provinsi,
                        'jabatan_peran' => trim('Wasit ' . ($w->tingkat_wasit ?? '')),
                        'predikat' => $predikatDefault,
                        'tanggal_terbit' => $tanggalTerbit,
                    ]);
                    $res === 'created' ? $created++ : $updated++;
                }
            } elseif ($request->mode === 'master_pelatih') {
                $ids = $request->input('selected_ids', []);
                $pelatihs = Pelatih::with(['user', 'pengprov.provinsi'])->whereIn('id', $ids)->get();
                foreach ($pelatihs as $p) {
                    $nama = $p->user?->name ?: ('Pelatih #' . $p->id);
                    $res = $this->upsertCertificate([
                        'template_id' => $template->id,
                        'penerima_tipe' => 'PELATIH',
                        'penerima_id' => $p->id,
                        'user_id' => $p->user_id,
                        'edisi_id' => $edisiId,
                        'nama_penerima' => strtoupper($nama),
                        'asal_instansi_tim' => $p->pengprov?->nama_pengprov ?: 'PP. PBVSI',
                        'provinsi_nama' => $p->pengprov?->provinsi?->nama_provinsi,
                        'jabatan_peran' => trim('Pelatih ' . ($p->tingkat_pelatih ?? '')),
                        'predikat' => $predikatDefault,
                        'tanggal_terbit' => $tanggalTerbit,
                    ]);
                    $res === 'created' ? $created++ : $updated++;
                }
            } elseif ($request->mode === 'manual_batch') {
                $request->validate([
                    'penerima_tipe' => 'required|string|max:50',
                    'batch_lines' => 'required|string',
                ]);
                $lines = preg_split('/\r\n|\r|\n/', trim($request->batch_lines));
                foreach ($lines as $line) {
                    $line = trim($line);
                    if ($line === '') {
                        continue;
                    }
                    $parts = array_map('trim', explode('|', $line));
                    $nama = strtoupper($parts[0]);
                    $instansi = $parts[1] ?? $request->asal_instansi_tim;
                    $jabatan = $parts[2] ?? ($request->jabatan_peran ?: ucfirst(strtolower($request->penerima_tipe)));
                    $predikat = strtoupper($parts[3] ?? $predikatDefault);

                    $res = $this->upsertCertificate([
                        'template_id' => $template->id,
                        'penerima_tipe' => strtoupper($request->penerima_tipe),
                        'penerima_id' => null,
                        'user_id' => null,
                        'edisi_id' => $edisiId,
                        'nama_penerima' => $nama,
                        'asal_instansi_tim' => $instansi,
                        'jabatan_peran' => $jabatan,
                        'predikat' => $predikat,
                        'tanggal_terbit' => $tanggalTerbit,
                    ]);
                    $res === 'created' ? $created++ : $updated++;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal generate sertifikat: ' . $e->getMessage());
        }

        return redirect()->route('sertifikat.admin.index')
            ->with('success', "Berhasil memproses sertifikat: {$created} dibuat baru, {$updated} diperbarui (UPSERT).");
    }

    protected function upsertCertificate(array $data): string
    {
        $match = [
            'template_id' => $data['template_id'],
            'penerima_tipe' => $data['penerima_tipe'],
            'edisi_id' => $data['edisi_id'] ?? null,
            'nama_penerima' => $data['nama_penerima'],
        ];
        if (!empty($data['penerima_id'])) {
            $match['penerima_id'] = $data['penerima_id'];
            unset($match['nama_penerima']);
        }

        $existing = SertifikatTerbit::where($match)->first();
        if ($existing) {
            $existing->update($data);
            return 'updated';
        }

        $data['uuid_verifikasi'] = (string) Str::uuid();
        $data['nomor_sertifikat'] = $this->generateCertificateNumber($data['penerima_tipe'], $data['edisi_id'] ?? null);
        $data['status_aktif'] = true;

        SertifikatTerbit::create($data);
        return 'created';
    }

    protected function generateCertificateNumber(string $tipe, ?int $edisiId): string
    {
        $prefix = 'PBVSI/' . strtoupper(substr($tipe, 0, 3)) . '/' . date('Ym');
        if ($edisiId) {
            $prefix .= '/E' . $edisiId;
        }
        $seq = SertifikatTerbit::where('nomor_sertifikat', 'like', $prefix . '/%')->count() + 1;

        do {
            $candidate = $prefix . '/' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            $exists = SertifikatTerbit::where('nomor_sertifikat', $candidate)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }

    public function update(Request $request, int $id)
    {
        $cert = SertifikatTerbit::findOrFail($id);
        $request->validate([
            'nama_penerima' => 'required|string|max:200',
            'penerima_tipe' => 'required|string|max:50',
        ]);

        $cert->update([
            'nama_penerima' => strtoupper(trim($request->nama_penerima)),
            'penerima_tipe' => strtoupper(trim($request->penerima_tipe)),
            'asal_instansi_tim' => $request->asal_instansi_tim,
            'provinsi_nama' => $request->provinsi_nama,
            'jabatan_peran' => $request->jabatan_peran,
            'predikat' => strtoupper(trim($request->predikat ?: 'PESERTA')),
            'template_id' => $request->template_id ?: $cert->template_id,
            'status_aktif' => $request->boolean('status_aktif', true),
        ]);

        return back()->with('success', 'Data sertifikat berhasil diperbarui.');
    }

    public function toggleStatus(int $id)
    {
        $cert = SertifikatTerbit::findOrFail($id);
        $cert->update(['status_aktif' => !$cert->status_aktif]);
        return back()->with('success', 'Status sertifikat diperbarui.');
    }

    public function bulkUpdateTemplate(Request $request)
    {
        $request->validate([
            'target_template_id' => 'required|exists:sertifikat_template,id',
            'edisi_id' => 'nullable|exists:trn_edisi,id',
            'penerima_tipe' => 'nullable|string|max:50',
        ]);

        if (!$request->filled('edisi_id') && !$request->filled('penerima_tipe')) {
            return back()->with('error', 'Pilih minimal Edisi Turnamen atau Kategori Penerima untuk ubah template massal.');
        }

        $query = SertifikatTerbit::query();
        if ($request->filled('edisi_id')) {
            $query->where('edisi_id', $request->edisi_id);
        }
        if ($request->filled('penerima_tipe')) {
            $query->where('penerima_tipe', strtoupper($request->penerima_tipe));
        }

        $updated = $query->update(['template_id' => $request->target_template_id]);

        return back()->with('success', "Berhasil mengubah template pada {$updated} sertifikat.");
    }

    public function bulkTeamStatus(Request $request)
    {
        $request->validate([
            'edisi_id' => 'required|exists:trn_edisi,id',
            'asal_instansi_tim' => 'required|string|max:200',
            'equipe' => 'nullable|string|max:20',
            'status_aktif' => 'required|in:0,1',
        ]);

        $active = $request->status_aktif === '1';

        $certQuery = SertifikatTerbit::where('edisi_id', $request->edisi_id)
            ->where('asal_instansi_tim', $request->asal_instansi_tim);
        if ($request->filled('equipe')) {
            $certQuery->where('equipe', strtoupper($request->equipe));
        }

        $timIds = (clone $certQuery)->whereNotNull('peserta_tim_id')->pluck('peserta_tim_id')->unique()->toArray();
        $updatedCerts = $certQuery->update(['status_aktif' => $active]);

        if (!empty($timIds)) {
            \App\Models\PesertaTim::whereIn('id', $timIds)->update(['is_active' => $active]);
        }

        $label = $active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Tim {$request->asal_instansi_tim} berhasil {$label} ({$updatedCerts} sertifikat).");
    }

    public function destroy(int $id)
    {
        SertifikatTerbit::findOrFail($id)->delete();
        return back()->with('success', 'Sertifikat berhasil dihapus.');
    }

    public function previewPdf(int $id, SertifikatPdfService $pdfService)
    {
        $cert = SertifikatTerbit::with(['template', 'edisi.turnamen'])->findOrFail($id);
        return response($pdfService->outputPdf($cert, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="sertifikat-' . $cert->id . '.pdf"',
        ]);
    }

    public function templates()
    {
        $templates = SertifikatTemplate::with('edisi')->orderByDesc('id')->get();
        $edisis = Edisi::orderByDesc('tahun')->orderBy('nama_edisi')->get();
        return view('sertifikat.admin.templates', compact('templates', 'edisis'));
    }

    public function storeTemplate(Request $request)
    {
        $request->validate([
            'kode_template' => 'required|string|max:50|unique:sertifikat_template,kode_template',
            'nama_template' => 'required|string|max:150',
            'tipe_sertifikat' => 'required|string|max:50',
            'blade_view' => 'required|string|max:150',
            'orientasi' => 'required|in:L,P',
        ]);

        $bgPath = $this->handleUpload($request, 'background_file', 'assets/sertifikat/images');
        $logoKanan = $this->handleUpload($request, 'logo_kanan_file', 'assets/sertifikat/logo');
        $ttdKiri = $this->handleUpload($request, 'ttd_kiri_file', 'assets/sertifikat/images');
        $ttdKanan = $this->handleUpload($request, 'ttd_kanan_file', 'assets/sertifikat/images');

        SertifikatTemplate::create([
            'kode_template' => strtoupper(trim($request->kode_template)),
            'nama_template' => $request->nama_template,
            'tipe_sertifikat' => $request->tipe_sertifikat,
            'edisi_id' => $request->edisi_id ?: null,
            'blade_view' => $request->blade_view,
            'orientasi' => $request->orientasi,
            'background_image_path' => $bgPath ?: $request->background_image_path,
            'asset_logo_kanan' => $logoKanan ?: $request->asset_logo_kanan,
            'asset_ttd_kiri' => $ttdKiri ?: $request->asset_ttd_kiri,
            'asset_ttd_kanan' => $ttdKanan ?: ($request->asset_ttd_kanan ?: 'ttd_imam_stempel_new-2.png'),
            'text_header' => $request->text_header,
            'text_subheader' => $request->text_subheader,
            'text_description' => $request->text_description,
            'text_bottom_1' => $request->text_bottom_1,
            'text_bottom_2' => $request->text_bottom_2,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Template sertifikat berhasil ditambahkan.');
    }

    public function updateTemplate(Request $request, int $id)
    {
        $tpl = SertifikatTemplate::findOrFail($id);
        $request->validate([
            'kode_template' => 'nullable|string|max:50|unique:sertifikat_template,kode_template,' . $tpl->id,
            'nama_template' => 'required|string|max:150',
            'tipe_sertifikat' => 'required|string|max:50',
            'blade_view' => 'required|string|max:150',
            'orientasi' => 'required|in:L,P',
        ]);

        $bgPath = $this->handleUpload($request, 'background_file', 'assets/sertifikat/images');
        $logoKanan = $this->handleUpload($request, 'logo_kanan_file', 'assets/sertifikat/logo');
        $ttdKiri = $this->handleUpload($request, 'ttd_kiri_file', 'assets/sertifikat/images');
        $ttdKanan = $this->handleUpload($request, 'ttd_kanan_file', 'assets/sertifikat/images');

        $tpl->update([
            'kode_template' => $request->filled('kode_template') ? strtoupper(trim($request->kode_template)) : $tpl->kode_template,
            'nama_template' => $request->nama_template,
            'tipe_sertifikat' => $request->tipe_sertifikat,
            'edisi_id' => $request->edisi_id ?: null,
            'blade_view' => $request->blade_view,
            'orientasi' => $request->orientasi,
            'background_image_path' => $bgPath ?: ($request->background_image_path ?: $tpl->background_image_path),
            'asset_logo_kanan' => $logoKanan ?: ($request->asset_logo_kanan ?: $tpl->asset_logo_kanan),
            'asset_ttd_kiri' => $ttdKiri ?: ($request->asset_ttd_kiri ?: $tpl->asset_ttd_kiri),
            'asset_ttd_kanan' => $ttdKanan ?: ($request->asset_ttd_kanan ?: $tpl->asset_ttd_kanan),
            'text_header' => $request->text_header,
            'text_subheader' => $request->text_subheader,
            'text_description' => $request->text_description,
            'text_bottom_1' => $request->text_bottom_1,
            'text_bottom_2' => $request->text_bottom_2,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Template sertifikat berhasil diperbarui.');
    }

    public function duplicateTemplate(int $id)
    {
        $source = SertifikatTemplate::findOrFail($id);
        $copy = $source->replicate();

        $rootCode = preg_replace('/_COPY(_\d+)?$/', '', $source->kode_template);
        $baseCode = $rootCode . '_COPY';
        $code = $baseCode;
        $i = 2;
        while (SertifikatTemplate::where('kode_template', $code)->exists()) {
            $code = $baseCode . '_' . $i++;
        }

        $rootName = preg_replace('/\s*\(Salinan(\s+\d+)?\)$/', '', $source->nama_template);
        $suffixName = $code === $baseCode ? ' (Salinan)' : ' (Salinan ' . ($i - 1) . ')';

        $copy->kode_template = $code;
        $copy->nama_template = $rootName . $suffixName;
        $copy->save();

        return redirect()->route('sertifikat.admin.templates.editor', $copy->id)
            ->with('success', "Template berhasil diduplikasi menjadi {$copy->kode_template}. Silakan ganti background/judul lalu simpan.");
    }

    public function toggleEdisiPublik(int $edisiId)
    {
        $edisi = Edisi::findOrFail($edisiId);
        $edisi->update(['show_sertifikat_publik' => !$edisi->show_sertifikat_publik]);
        return back()->with('success', "Visibilitas direktori sertifikat untuk {$edisi->nama_edisi} diperbarui.");
    }

    public function editor(int $id)
    {
        $template = SertifikatTemplate::with('edisi')->findOrFail($id);

        $sample = SertifikatTerbit::where('template_id', $template->id)->first();
        if (!$sample) {
            $sample = new SertifikatTerbit([
                'nomor_sertifikat' => 'PBVSI/CONTOH/202612/00001',
                'uuid_verifikasi' => '00000000-0000-0000-0000-000000000000',
                'penerima_tipe' => 'PEMAIN',
                'nama_penerima' => 'NAMA CONTOH PENERIMA',
                'asal_instansi_tim' => 'KLUB / INSTANSI CONTOH',
                'provinsi_nama' => 'JAWA TIMUR',
                'equipe' => 'PA',
                'jabatan_peran' => 'Pemain',
                'predikat' => 'JUARA I',
                'tanggal_terbit' => now()->toDateString(),
            ]);
            $sample->setRelation('edisi', $template->edisi);
        }

        $imageFiles = collect(glob(public_path('assets/sertifikat/images/*.{jpg,jpeg,png,webp,pdf,JPG,JPEG,PNG}'), GLOB_BRACE) ?: [])
            ->map(fn ($f) => 'assets/sertifikat/images/' . basename($f))
            ->values();
        $logoFiles = collect(glob(public_path('assets/sertifikat/logo/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG}'), GLOB_BRACE) ?: [])
            ->map(fn ($f) => 'assets/sertifikat/logo/' . basename($f))
            ->values();

        $layout = $template->layout_config;
        if (empty($layout) || empty($layout['elements'])) {
            $layout = [
                'enabled' => false,
                'elements' => [
                    [
                        'id' => 'el_nomor',
                        'type' => 'text',
                        'label' => 'Nomor Sertifikat',
                        'content' => '{{nomor_sertifikat}}',
                        'x' => 25, 'y' => 28, 'w' => 50, 'h' => 5,
                        'fontSize' => 11, 'fontWeight' => 'bold', 'fontFamily' => 'sans-serif',
                        'color' => '#374151', 'textAlign' => 'center',
                    ],
                    [
                        'id' => 'el_nama',
                        'type' => 'text',
                        'label' => 'Nama Penerima',
                        'content' => '{{nama_penerima}}',
                        'x' => 15, 'y' => 44, 'w' => 70, 'h' => 8,
                        'fontSize' => 22, 'fontWeight' => 'bold', 'fontFamily' => 'serif',
                        'color' => '#1e3a8a', 'textAlign' => 'center',
                    ],
                    [
                        'id' => 'el_predikat',
                        'type' => 'text',
                        'label' => 'Predikat',
                        'content' => '{{predikat}}',
                        'x' => 20, 'y' => 54, 'w' => 60, 'h' => 7,
                        'fontSize' => 18, 'fontWeight' => 'bold', 'fontFamily' => 'sans-serif',
                        'color' => '#cc1f2d', 'textAlign' => 'center',
                    ],
                    [
                        'id' => 'el_tim',
                        'type' => 'text',
                        'label' => 'Tim / Instansi',
                        'content' => '{{asal_instansi_tim}}',
                        'x' => 15, 'y' => 62, 'w' => 70, 'h' => 6,
                        'fontSize' => 14, 'fontWeight' => 'bold', 'fontFamily' => 'sans-serif',
                        'color' => '#111827', 'textAlign' => 'center',
                    ],
                    [
                        'id' => 'el_ttd',
                        'type' => 'image',
                        'label' => 'TTD & Stempel',
                        'imagePath' => 'assets/sertifikat/images/' . ($template->asset_ttd_kanan ?: 'ttd_imam_stempel_new-2.png'),
                        'x' => 33, 'y' => 74, 'w' => 34, 'h' => 16,
                    ],
                    [
                        'id' => 'el_qr',
                        'type' => 'qrcode',
                        'label' => 'QR Code Validasi',
                        'x' => 78, 'y' => 74, 'w' => 13, 'h' => 18,
                    ],
                ],
            ];
        }

        return view('sertifikat.admin.editor', compact('template', 'sample', 'layout', 'imageFiles', 'logoFiles'));
    }

    public function saveLayout(Request $request, int $id)
    {
        $template = SertifikatTemplate::findOrFail($id);
        $request->validate([
            'orientasi' => 'required|in:L,P',
            'layout_json' => 'required|string',
        ]);

        $decoded = json_decode($request->layout_json, true);
        if (!is_array($decoded)) {
            return response()->json(['status' => 'error', 'message' => 'Format JSON layout tidak valid.'], 422);
        }

        $bgPath = $request->input('background_image_path');
        $template->update([
            'orientasi' => $request->orientasi,
            'background_image_path' => $bgPath !== null ? $bgPath : $template->background_image_path,
            'layout_config' => [
                'enabled' => (bool) ($decoded['enabled'] ?? true),
                'elements' => $decoded['elements'] ?? [],
            ],
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => 'Layout sertifikat berhasil disimpan!',
        ]);
    }

    public function uploadAsset(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:15360',
        ]);

        $path = $this->handleUpload($request, 'file', 'assets/sertifikat/images');
        return response()->json([
            'status' => 'ok',
            'path' => $path,
            'url' => asset($path),
            'is_pdf' => str_ends_with(strtolower($path), '.pdf'),
        ]);
    }

    public function previewTemplatePdf(int $id, SertifikatPdfService $pdfService)
    {
        $template = SertifikatTemplate::with('edisi')->findOrFail($id);
        $cert = SertifikatTerbit::with(['template', 'edisi.turnamen'])->where('template_id', $template->id)->first();

        if (!$cert) {
            $cert = new SertifikatTerbit([
                'template_id' => $template->id,
                'nomor_sertifikat' => 'PBVSI/CONTOH/202612/00001',
                'uuid_verifikasi' => '00000000-0000-0000-0000-000000000000',
                'penerima_tipe' => 'PEMAIN',
                'nama_penerima' => 'NAMA CONTOH PENERIMA',
                'asal_instansi_tim' => 'KLUB / INSTANSI CONTOH',
                'provinsi_nama' => 'JAWA TIMUR',
                'equipe' => 'PA',
                'jabatan_peran' => 'Pemain',
                'predikat' => 'JUARA I',
                'tanggal_terbit' => now()->toDateString(),
            ]);
            $cert->setRelation('template', $template);
            $cert->setRelation('edisi', $template->edisi);
        }

        return response($pdfService->outputPdf($cert, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="preview-template-' . $template->id . '.pdf"',
        ]);
    }

    protected function handleUpload(Request $request, string $field, string $targetDir): ?string
    {
        if (!$request->hasFile($field)) {
            return null;
        }
        $file = $request->file($field);
        $filename = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();
        $file->move(public_path($targetDir), $filename);
        return $targetDir . '/' . $filename;
    }
}
