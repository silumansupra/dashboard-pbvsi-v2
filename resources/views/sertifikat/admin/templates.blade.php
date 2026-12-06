@extends('layouts.app')

@section('title', 'Manajemen Template Sertifikat - PBVSI')

@section('content')
<div class="breadcrumb-custom">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('sertifikat.admin.index') }}">Manajemen Sertifikat</a></li>
            <li class="breadcrumb-item active" aria-current="page">Template Sertifikat</li>
        </ol>
    </nav>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Template Sertifikat PBVSI</h3>
        <p class="text-muted small mb-0">Atur layout Blade (template lama maupun universal), background, teks, dan tanda tangan.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTemplateModal">
        <i class="fa-solid fa-plus me-1"></i> Tambah Template
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Nama Template</th>
                    <th>Tipe</th>
                    <th>Layout View</th>
                    <th>Edisi Tertaut</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($templates as $tpl)
                    <tr>
                        <td><code>{{ $tpl->kode_template }}</code></td>
                        <td class="fw-semibold">{{ $tpl->nama_template }}</td>
                        <td><span class="badge bg-info-subtle text-info">{{ $tpl->tipe_sertifikat }}</span></td>
                        <td><code class="small">{{ $tpl->blade_view }}</code> ({{ $tpl->orientasi }})</td>
                        <td class="small">{{ $tpl->edisi?->nama_edisi ?: 'Umum / Fleksibel' }}</td>
                        <td>
                            <span class="badge {{ $tpl->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $tpl->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('sertifikat.admin.templates.editor', $tpl->id) }}" class="btn btn-primary" title="Live Drag & Drop Editor">
                                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Live Editor
                                </a>
                                <a href="{{ route('sertifikat.admin.templates.preview_pdf', $tpl->id) }}" target="_blank" class="btn btn-outline-danger" title="Preview PDF">
                                    <i class="fa-solid fa-file-pdf"></i>
                                </a>
                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editTpl{{ $tpl->id }}">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                            </div>
                        </td>
                    </tr>

                    <div class="modal fade" id="editTpl{{ $tpl->id }}" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <form method="POST" action="{{ route('sertifikat.admin.templates.update', $tpl->id) }}" enctype="multipart/form-data" class="modal-content">
                                @csrf @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit Template: {{ $tpl->kode_template }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Nama Template</label>
                                        <input type="text" name="nama_template" value="{{ $tpl->nama_template }}" class="form-control" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Tipe</label>
                                        <input type="text" name="tipe_sertifikat" value="{{ $tpl->tipe_sertifikat }}" class="form-control" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Orientasi</label>
                                        <select name="orientasi" class="form-select">
                                            <option value="L" @selected($tpl->orientasi === 'L')>Landscape (L)</option>
                                            <option value="P" @selected($tpl->orientasi === 'P')>Portrait (P)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Blade View</label>
                                        <select name="blade_view" class="form-select">
                                            @foreach(['sertifikat.templates.universal' => 'Universal Modern (Semua Peran)', 'sertifikat.templates.u19_2026' => 'Template Kejurnas U-19 2026 (Portrait PDF)', 'sertifikat.templates.u18_2026' => 'Template Kejurnas U-18 2026', 'sertifikat.templates.u19_2025' => 'Template Kejurnas U-19 2025', 'sertifikat.templates.classic' => 'Template Klasik (2022-2025 & LO)'] as $v => $lbl)
                                                <option value="{{ $v }}" @selected($tpl->blade_view === $v)>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Tautkan Edisi (Opsional)</label>
                                        <select name="edisi_id" class="form-select">
                                            <option value="">-- Tidak Tertaut Edisi --</option>
                                            @foreach($edisis as $ed)
                                                <option value="{{ $ed->id }}" @selected($tpl->edisi_id == $ed->id)>{{ $ed->nama_edisi }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Text Header</label>
                                        <input type="text" name="text_header" value="{{ $tpl->text_header }}" class="form-control">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Text Subheader</label>
                                        <input type="text" name="text_subheader" value="{{ $tpl->text_subheader }}" class="form-control">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Text Deskripsi</label>
                                        <textarea name="text_description" rows="2" class="form-control">{{ $tpl->text_description }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Text Bawah 1</label>
                                        <input type="text" name="text_bottom_1" value="{{ $tpl->text_bottom_1 }}" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Text Bawah 2 (Tempat/Tanggal)</label>
                                        <input type="text" name="text_bottom_2" value="{{ $tpl->text_bottom_2 }}" class="form-control">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Upload Background Baru</label>
                                        <input type="file" name="background_file" class="form-control form-control-sm">
                                        <small class="text-muted">{{ $tpl->background_image_path }}</small>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Upload TTD Kiri</label>
                                        <input type="file" name="ttd_kiri_file" class="form-control form-control-sm">
                                        <small class="text-muted">{{ $tpl->asset_ttd_kiri }}</small>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Upload TTD Kanan</label>
                                        <input type="file" name="ttd_kanan_file" class="form-control form-control-sm">
                                        <small class="text-muted">{{ $tpl->asset_ttd_kanan }}</small>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary">Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Add Template Modal -->
<div class="modal fade" id="addTemplateModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('sertifikat.admin.templates.store') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Tambah Template Sertifikat Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Kode Template *</label>
                    <input type="text" name="kode_template" class="form-control" placeholder="TPL_PELATIH_2026" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Nama Template *</label>
                    <input type="text" name="nama_template" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Orientasi</label>
                    <select name="orientasi" class="form-select">
                        <option value="L">Landscape (L)</option>
                        <option value="P">Portrait (P)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Tipe Sertifikat</label>
                    <select name="tipe_sertifikat" class="form-select">
                        <option value="KEJURNAS_PESERTA">KEJURNAS_PESERTA</option>
                        <option value="KURSUS_PELATIH">KURSUS_PELATIH</option>
                        <option value="KURSUS_WASIT">KURSUS_WASIT</option>
                        <option value="PENGHARGAAN">PENGHARGAAN</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Blade View</label>
                    <select name="blade_view" class="form-select">
                        <option value="sertifikat.templates.universal">Universal Modern</option>
                        <option value="sertifikat.templates.u18_2026">Template U-18 2026</option>
                        <option value="sertifikat.templates.u19_2025">Template U-19 2025</option>
                        <option value="sertifikat.templates.classic">Template Klasik</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Edisi (Opsional)</label>
                    <select name="edisi_id" class="form-select">
                        <option value="">-- Umum --</option>
                        @foreach($edisis as $ed)
                            <option value="{{ $ed->id }}">{{ $ed->nama_edisi }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Text Header</label>
                    <input type="text" name="text_header" class="form-control" placeholder="SERTIFIKAT PENGHARGAAN">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Text Deskripsi</label>
                    <textarea name="text_description" rows="2" class="form-control"></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Background Image</label>
                    <input type="file" name="background_file" class="form-control form-control-sm">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">TTD Kiri</label>
                    <input type="file" name="ttd_kiri_file" class="form-control form-control-sm">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">TTD Kanan</label>
                    <input type="file" name="ttd_kanan_file" class="form-control form-control-sm">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Template</button>
            </div>
        </form>
    </div>
</div>
@endsection
