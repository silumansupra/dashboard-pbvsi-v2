@extends('layouts.app')

@section('title', 'Manajemen Sertifikat PBVSI')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<style>
    .select2-container--bootstrap-5 .select2-selection--single {
        min-height: calc(1.5em + 0.75rem + 2px);
        padding: 0.375rem 2.25rem 0.375rem 0.75rem;
        font-size: 0.875rem;
        border-color: #dee2e6;
        border-radius: 0.25rem;
    }
    .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
        line-height: 1.5;
        padding-left: 0;
        color: #495057;
    }
</style>
@endpush

@section('content')
<div class="breadcrumb-custom">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Manajemen Sertifikat</li>
        </ol>
    </nav>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1">Direktori & Penerbitan Sertifikat PBVSI</h3>
        <p class="text-muted small mb-0">Kelola sertifikat Pemain, Pelatih, Wasit, Official, Panitia, dan event resmi PBVSI.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('sertifikat.publik.index') }}" target="_blank" class="btn btn-outline-secondary">
            <i class="fa-solid fa-globe me-1"></i> Halaman Publik
        </a>
        <button type="button" class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#bulkTemplateModal">
            <i class="fa-solid fa-layer-group me-1"></i> Ubah Template Massal
        </button>
        <button type="button" class="btn btn-outline-warning text-dark" data-bs-toggle="modal" data-bs-target="#bulkTeamStatusModal">
            <i class="fa-solid fa-ban me-1"></i> Nonaktifkan / Aktifkan Tim
        </button>
        <a href="{{ route('sertifikat.admin.templates') }}" class="btn btn-outline-primary">
            <i class="fa-solid fa-palette me-1"></i> Kelola Template
        </a>
        <a href="{{ route('sertifikat.admin.generate') }}" class="btn btn-primary">
            <i class="fa-solid fa-plus me-1"></i> Terbitkan / Generate Sertifikat
        </a>
    </div>
</div>

<!-- STATS CARDS -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="rounded-3 bg-primary-subtle text-primary p-3 me-3"><i class="fa-solid fa-certificate fa-lg"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Total Sertifikat</div>
                    <h4 class="fw-bold mb-0">{{ number_format($stats['total'], 0, ',', '.') }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="rounded-3 bg-success-subtle text-success p-3 me-3"><i class="fa-solid fa-volleyball fa-lg"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Pemain</div>
                    <h4 class="fw-bold mb-0">{{ number_format($stats['pemain'], 0, ',', '.') }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="rounded-3 bg-warning-subtle text-warning p-3 me-3"><i class="fa-solid fa-whistle fa-lg"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Pelatih & Wasit</div>
                    <h4 class="fw-bold mb-0">{{ number_format($stats['pelatih'] + $stats['wasit'], 0, ',', '.') }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="rounded-3 bg-info-subtle text-info p-3 me-3"><i class="fa-solid fa-user-tie fa-lg"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Official & Panitia</div>
                    <h4 class="fw-bold mb-0">{{ number_format($stats['official_panitia'], 0, ',', '.') }}</h4>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- FILTER -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('sertifikat.admin.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Turnamen / Edisi</label>
                <select name="edisi_id" class="form-select select2-filter" data-placeholder="-- Semua Edisi --">
                    <option value="">-- Semua Edisi --</option>
                    @foreach($edisis as $ed)
                        <option value="{{ $ed->id }}" @selected(request('edisi_id') == $ed->id)>
                            {{ $ed->nama_edisi }} ({{ $ed->tahun }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Kategori Penerima</label>
                <select name="penerima_tipe" class="form-select select2-filter" data-placeholder="-- Semua Kategori --">
                    <option value="">-- Semua Kategori --</option>
                    @foreach(['PEMAIN', 'PELATIH', 'WASIT', 'OFFICIAL', 'PANITIA', 'TIM', 'LAINNYA'] as $t)
                        <option value="{{ $t }}" @selected(request('penerima_tipe') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Cari Nama / Nomor / Tim</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Ketik nama atau nomor...">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
                <a href="{{ route('sertifikat.admin.index') }}" class="btn btn-light border">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- TABLE -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nomor / Tanggal</th>
                    <th>Nama Penerima</th>
                    <th>Kategori & Peran</th>
                    <th>Tim / Instansi</th>
                    <th>Event / Template</th>
                    <th>Predikat</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sertifikats as $item)
                    <tr>
                        <td>
                            <div class="fw-semibold small text-dark">{{ $item->nomor_sertifikat }}</div>
                            <div class="text-muted" style="font-size: 11px;">{{ $item->tanggal_terbit?->format('d M Y') }}</div>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $item->nama_penerima }}</div>
                            @if($item->legacy_id)
                                <span class="badge bg-secondary-subtle text-secondary" style="font-size: 10px;">Legacy: {{ $item->legacy_id }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary">{{ $item->penerima_tipe }}</span>
                            <div class="small text-muted">{{ $item->jabatan_peran }}</div>
                        </td>
                        <td>
                            <div class="small fw-semibold">{{ $item->asal_instansi_tim ?: '-' }}</div>
                            @if($item->provinsi_nama)
                                <div class="text-muted" style="font-size: 11px;">{{ $item->provinsi_nama }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="small fw-semibold">{{ $item->edisi?->nama_edisi ?: '-' }}</div>
                            <div class="text-muted" style="font-size: 11px;">{{ $item->template?->nama_template }}</div>
                        </td>
                        <td><span class="badge bg-warning-subtle text-dark">{{ $item->predikat ?: 'PESERTA' }}</span></td>
                        <td>
                            <form method="POST" action="{{ route('sertifikat.admin.toggle', $item->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $item->status_aktif ? 'btn-success-subtle text-success' : 'btn-danger-subtle text-danger' }}">
                                    {{ $item->status_aktif ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('sertifikat.admin.pdf', $item->id) }}" target="_blank" class="btn btn-outline-danger" title="Preview PDF">
                                    <i class="fa-solid fa-file-pdf"></i>
                                </a>
                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal{{ $item->id }}" title="Edit">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form method="POST" action="{{ route('sertifikat.admin.destroy', $item->id) }}" onsubmit="return confirm('Hapus sertifikat ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-secondary" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">Belum ada data sertifikat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($sertifikats->hasPages())
        <div class="card-footer bg-white">
            {{ $sertifikats->links() }}
        </div>
    @endif
</div>
@endsection

@push('modals')
    <div class="modal fade" id="bulkTeamStatusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('sertifikat.admin.bulk_team_status') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-ban me-1 text-danger"></i> Nonaktifkan / Aktifkan Tim</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Turnamen / Edisi <span class="text-danger">*</span></label>
                        <select name="edisi_id" class="form-select" required>
                            @foreach($edisis as $ed)
                                <option value="{{ $ed->id }}" @selected(request('edisi_id') == $ed->id)>{{ $ed->nama_edisi }} ({{ $ed->tahun }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-8">
                        <label class="form-label small fw-semibold">Nama Tim <span class="text-danger">*</span></label>
                        <input type="text" name="asal_instansi_tim" list="timSuggestions" class="form-control" placeholder="Contoh: AIRU MIMIKA" required>
                        <datalist id="timSuggestions">
                            @foreach($timList->pluck('asal_instansi_tim')->unique() as $tName)
                                <option value="{{ $tName }}">
                            @endforeach
                        </datalist>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Kategori (Opsional)</label>
                        <select name="equipe" class="form-select">
                            <option value="">Semua</option>
                            <option value="PA">PA (Putra)</option>
                            <option value="PI">PI (Putri)</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Aksi <span class="text-danger">*</span></label>
                        <select name="status_aktif" class="form-select" required>
                            <option value="0">Nonaktifkan (Sembunyikan dari Web &amp; Sertifikat)</option>
                            <option value="1">Aktifkan Kembali</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Terapkan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="bulkTemplateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('sertifikat.admin.bulk_template') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-layer-group me-1"></i> Ubah Template Massal</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Filter Turnamen / Edisi</label>
                        <select name="edisi_id" class="form-select">
                            <option value="">-- Semua Edisi --</option>
                            @foreach($edisis as $ed)
                                <option value="{{ $ed->id }}" @selected(request('edisi_id') == $ed->id)>{{ $ed->nama_edisi }} ({{ $ed->tahun }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Filter Kategori Penerima</label>
                        <select name="penerima_tipe" class="form-select">
                            <option value="">-- Semua Kategori --</option>
                            @foreach(['PEMAIN', 'PELATIH', 'WASIT', 'OFFICIAL', 'PANITIA', 'TIM', 'LAINNYA'] as $t)
                                <option value="{{ $t }}" @selected(request('penerima_tipe') === $t)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Target Template Baru <span class="text-danger">*</span></label>
                        <select name="target_template_id" class="form-select" required>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}">[{{ $tpl->kode_template }}] {{ $tpl->nama_template }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Terapkan ke Semua</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($sertifikats as $item)
        <div class="modal fade" id="editModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('sertifikat.admin.update', $item->id) }}" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Sertifikat</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Nama Penerima</label>
                            <input type="text" name="nama_penerima" value="{{ $item->nama_penerima }}" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Kategori</label>
                            <select name="penerima_tipe" class="form-select">
                                @foreach(['PEMAIN', 'PELATIH', 'WASIT', 'OFFICIAL', 'PANITIA', 'TIM', 'LAINNYA'] as $t)
                                    <option value="{{ $t }}" @selected($item->penerima_tipe === $t)>{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Jabatan / Peran</label>
                            <input type="text" name="jabatan_peran" value="{{ $item->jabatan_peran }}" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Tim / Instansi</label>
                            <input type="text" name="asal_instansi_tim" value="{{ $item->asal_instansi_tim }}" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Provinsi</label>
                            <input type="text" name="provinsi_nama" value="{{ $item->provinsi_nama }}" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Predikat</label>
                            <input type="text" name="predikat" value="{{ $item->predikat }}" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Template PDF</label>
                            <select name="template_id" class="form-select">
                                @foreach($templates as $tpl)
                                    <option value="{{ $tpl->id }}" @selected($item->template_id == $tpl->id)>{{ $tpl->nama_template }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endpush

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(function () {
        $('.select2-filter').each(function () {
            $(this).select2({
                theme: 'bootstrap-5',
                width: '100%',
                allowClear: true,
                placeholder: $(this).data('placeholder') || '-- Pilih --'
            });
        });
    });
</script>
@endpush
