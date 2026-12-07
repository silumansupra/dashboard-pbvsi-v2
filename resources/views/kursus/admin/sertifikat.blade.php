@extends('layouts.app')

@section('title', 'Data Sertifikat Kursus Wasit & Pelatih')

@section('content')
<div class="breadcrumb-custom">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('kursus.admin.index') }}">Manajemen Kursus/Pelatihan</a></li>
            <li class="breadcrumb-item active" aria-current="page">Data Sertifikat</li>
        </ol>
    </nav>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="fw-bold mb-1">Data Sertifikat Kursus Wasit &amp; Pelatih</h3>
        <p class="text-muted small mb-0">Kelola dan pantau sertifikat sertifikasi 2 halaman yang terbit dari kegiatan kursus (terpisah dari sertifikat kejuaraan).</p>
    </div>
    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalGenerateDariSertifikat">
        <i class="fa-solid fa-certificate me-1"></i> Terbitkan Sertifikat per Kegiatan
    </button>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Total Sertifikat Kursus</div><div class="fs-4 fw-bold">{{ $stats['total'] }}</div></div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Sertifikat Wasit</div><div class="fs-4 fw-bold text-info">{{ $stats['wasit'] }}</div></div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Sertifikat Pelatih</div><div class="fs-4 fw-bold text-primary">{{ $stats['pelatih'] }}</div></div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Status Aktif</div><div class="fs-4 fw-bold text-success">{{ $stats['aktif'] }}</div></div></div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small mb-1">Filter Data Kursus / Pelatihan</label>
                <select name="kegiatan_id" class="form-select form-select-sm">
                    <option value="">-- Semua Kegiatan Kursus --</option>
                    @foreach($kegiatans as $k)
                        <option value="{{ $k->id }}" @selected((string) request('kegiatan_id') === (string) $k->id)>
                            [{{ $k->bidang_kursus }} - {{ $k->level_tingkat }}] {{ $k->nama_kegiatan }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Bidang</label>
                <select name="penerima_tipe" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="WASIT" @selected(request('penerima_tipe') === 'WASIT')>WASIT</option>
                    <option value="PELATIH" @selected(request('penerima_tipe') === 'PELATIH')>PELATIH</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Cari Nama / Nomor Sertifikat</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Nomor sertifikat, nama, daerah...">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="fa-solid fa-magnifying-glass me-1"></i> Filter</button>
                <a href="{{ route('kursus.admin.sertifikat.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Nomor Sertifikat</th>
                    <th>Penerima</th>
                    <th>Kegiatan Kursus</th>
                    <th>Jabatan / Level</th>
                    <th>Tanggal Terbit</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sertifikats as $s)
                    <tr>
                        <td>
                            <code class="fw-bold">{{ $s->nomor_sertifikat }}</code>
                            <div class="text-muted" style="font-size: 11px;">{{ $s->uuid_verifikasi }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $s->nama_penerima }}</div>
                            <div class="text-muted">{{ $s->asal_instansi_tim ?: '-' }}</div>
                        </td>
                        <td>
                            <a href="{{ route('kursus.admin.show', $s->kegiatan_kursus_id) }}" class="text-decoration-none">
                                {{ Str::limit($s->kegiatanKursus?->nama_kegiatan, 40) }}
                            </a>
                        </td>
                        <td>
                            <span class="badge {{ $s->penerima_tipe === 'WASIT' ? 'bg-info text-dark' : 'bg-primary' }}">{{ $s->penerima_tipe }}</span>
                            <div class="mt-1">{{ $s->jabatan_peran }}</div>
                        </td>
                        <td>{{ $s->tanggal_terbit?->format('d M Y') }}</td>
                        <td>
                            <span class="badge {{ $s->status_aktif ? 'bg-success' : 'bg-secondary' }}">
                                {{ $s->status_aktif ? 'AKTIF' : 'NONAKTIF' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('sertifikat.admin.pdf', $s->id) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="Preview PDF 2 Halaman">
                                    <i class="fa-regular fa-file-pdf me-1"></i> PDF
                                </a>
                                <a href="{{ route('sertifikat.validasi.uuid', $s->uuid_verifikasi) }}" target="_blank" class="btn btn-sm btn-outline-info" title="Cek Validasi QR">
                                    <i class="fa-solid fa-qrcode"></i>
                                </a>
                                <form method="POST" action="{{ route('sertifikat.admin.toggle', $s->id) }}">
                                    @csrf
                                    <button class="btn btn-sm {{ $s->status_aktif ? 'btn-outline-warning' : 'btn-outline-success' }}" title="Toggle Status">
                                        <i class="fa-solid fa-power-off"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada sertifikat kursus Wasit/Pelatih yang diterbitkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($sertifikats->hasPages())
        <div class="card-footer bg-white">{{ $sertifikats->links() }}</div>
    @endif
</div>

<!-- Modal Terbitkan Sertifikat per Kegiatan -->
<div class="modal fade" id="modalGenerateDariSertifikat" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="formGenerateSertifikat" action="{{ route('kursus.admin.generate_sertifikat', $kegiatans->first()?->id ?? 0) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Terbitkan Sertifikat Peserta Lulus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small">Pilih Kegiatan Kursus *</label>
                    <select id="selectKegiatanGenerate" class="form-select" required>
                        @foreach($kegiatans as $k)
                            <option value="{{ $k->id }}" data-action="{{ route('kursus.admin.generate_sertifikat', $k->id) }}" data-tpl="{{ $k->template_id }}">
                                [{{ $k->bidang_kursus }} - {{ $k->level_tingkat }}] {{ $k->nama_kegiatan }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Template Sertifikat</label>
                    <select name="template_id" id="selectTemplateGenerate" class="form-select">
                        @foreach($templates as $tpl)
                            <option value="{{ $tpl->id }}">{{ $tpl->nama_template }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Tanggal Terbit *</label>
                    <input type="date" name="tanggal_terbit" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="form-text">Hanya peserta berstatus <strong>LULUS</strong> pada kegiatan terpilih yang akan diterbitkan sertifikatnya.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success">Terbitkan Sekarang</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const selKeg = document.getElementById('selectKegiatanGenerate');
    const selTpl = document.getElementById('selectTemplateGenerate');
    const formGen = document.getElementById('formGenerateSertifikat');

    function syncGenerateAction() {
        const opt = selKeg.options[selKeg.selectedIndex];
        if (!opt) return;
        formGen.action = opt.dataset.action;
        if (opt.dataset.tpl && selTpl) {
            selTpl.value = opt.dataset.tpl;
        }
    }
    selKeg?.addEventListener('change', syncGenerateAction);
    syncGenerateAction();
</script>
@endpush
