@extends('layouts.app')

@section('title', 'Terbitkan & Generate Sertifikat - PBVSI')

@section('content')
<div class="breadcrumb-custom">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('sertifikat.admin.index') }}">Manajemen Sertifikat</a></li>
            <li class="breadcrumb-item active" aria-current="page">Terbitkan Sertifikat</li>
        </ol>
    </nav>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row g-4" x-data="{ mode: 'roster_pemain' }">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0"><i class="fa-solid fa-wand-magic-sparkles me-2 text-primary"></i>Generate Sertifikat Massal / Perorangan (UPSERT)</h5>
            </div>
            <div class="card-body">
                <ul class="nav nav-pills mb-4 gap-2">
                    <li class="nav-item">
                        <button type="button" class="nav-link" :class="mode === 'roster_pemain' ? 'active' : 'border'" @click="mode = 'roster_pemain'">Pemain Turnamen</button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" :class="mode === 'official_tim' ? 'active' : 'border'" @click="mode = 'official_tim'">Official & Pelatih Tim</button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" :class="mode === 'master_wasit' ? 'active' : 'border'" @click="mode = 'master_wasit'">Master Wasit</button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" :class="mode === 'master_pelatih' ? 'active' : 'border'" @click="mode = 'master_pelatih'">Master Pelatih</button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" :class="mode === 'manual_batch' ? 'active' : 'border'" @click="mode = 'manual_batch'">Input Manual / Panitia / Lainnya</button>
                    </li>
                </ul>

                <form method="POST" action="{{ route('sertifikat.admin.generate.store') }}">
                    @csrf
                    <input type="hidden" name="mode" :value="mode">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Template Sertifikat <span class="text-danger">*</span></label>
                            <select name="template_id" class="form-select" required>
                                @foreach($templates as $tpl)
                                    <option value="{{ $tpl->id }}">[{{ $tpl->kode_template }}] {{ $tpl->nama_template }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Edisi Turnamen / Event</label>
                            <select name="edisi_id" class="form-select" :required="mode === 'roster_pemain' || mode === 'official_tim'">
                                <option value="">-- Opsional / Non-Turnamen --</option>
                                @foreach($edisis as $ed)
                                    <option value="{{ $ed->id }}">{{ $ed->nama_edisi }} ({{ $ed->tahun }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Predikat Default</label>
                            <input type="text" name="predikat" class="form-control" value="PESERTA" placeholder="PESERTA / JUARA I / LULUS">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Tanggal Terbit <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_terbit" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>

                    <hr class="my-4">

                    <template x-if="mode === 'roster_pemain'">
                        <div class="alert alert-info mb-0">
                            <i class="fa-solid fa-circle-info me-1"></i>
                            Sistem akan menarik seluruh pemain pada <code>trn_roster</code> untuk Edisi Turnamen yang dipilih secara otomatis (UPSERT — data yang sudah ada diperbarui, tidak diduplikasi).
                        </div>
                    </template>

                    <template x-if="mode === 'official_tim'">
                        <div class="alert alert-info mb-0">
                            <i class="fa-solid fa-circle-info me-1"></i>
                            Sistem akan menarik seluruh Official dan Pelatih dari <code>trn_official</code> untuk Edisi Turnamen yang dipilih (jabatan *Coach* otomatis dikategorikan sebagai <strong>PELATIH</strong>).
                        </div>
                    </template>

                    <template x-if="mode === 'master_wasit'">
                        <div>
                            <label class="form-label fw-semibold small">Pilih Wasit dari Bank Personel ({{ $wasits->count() }} aktif)</label>
                            <div class="border rounded p-2" style="max-height: 260px; overflow-y: auto;">
                                @foreach($wasits as $w)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="selected_ids[]" value="{{ $w->id }}" id="w{{ $w->id }}">
                                        <label class="form-check-label small" for="w{{ $w->id }}">
                                            <strong>{{ $w->user?->name ?? 'Wasit #' . $w->id }}</strong> — {{ $w->tingkat_wasit ?? $w->kategori_wasit }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </template>

                    <template x-if="mode === 'master_pelatih'">
                        <div>
                            <label class="form-label fw-semibold small">Pilih Pelatih dari Bank Personel ({{ $pelatihs->count() }} aktif)</label>
                            <div class="border rounded p-2" style="max-height: 260px; overflow-y: auto;">
                                @foreach($pelatihs as $p)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="selected_ids[]" value="{{ $p->id }}" id="p{{ $p->id }}">
                                        <label class="form-check-label small" for="p{{ $p->id }}">
                                            <strong>{{ $p->user?->name ?? 'Pelatih #' . $p->id }}</strong> — {{ $p->tingkat_pelatih ?? 'Nasional' }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </template>

                    <template x-if="mode === 'manual_batch'">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Kategori Penerima</label>
                                <select name="penerima_tipe" class="form-select">
                                    <option value="PANITIA">PANITIA</option>
                                    <option value="OFFICIAL">OFFICIAL</option>
                                    <option value="PELATIH">PELATIH</option>
                                    <option value="WASIT">WASIT</option>
                                    <option value="PEMAIN">PEMAIN</option>
                                    <option value="LAINNYA">LAINNYA</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Instansi / Tim Default</label>
                                <input type="text" name="asal_instansi_tim" class="form-control" placeholder="PP. PBVSI / Panitia">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Jabatan Default</label>
                                <input type="text" name="jabatan_peran" class="form-control" placeholder="Liaison Officer / Panitia">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Daftar Penerima (1 baris = 1 orang)</label>
                                <textarea name="batch_lines" rows="6" class="form-control font-monospace" placeholder="Format: NAMA LENGKAP | INSTANSI/TIM (opsional) | JABATAN (opsional) | PREDIKAT (opsional)&#10;BUDI SANTOSO | PP. PBVSI | Liaison Officer | PANITIA PELAKSANA&#10;SITI AMINAH | PENGPROV JATIM | Wasit Utama | WASIT BERTUGAS"></textarea>
                            </div>
                        </div>
                    </template>

                    <div class="mt-4 d-flex justify-content-end gap-2">
                        <a href="{{ route('sertifikat.admin.index') }}" class="btn btn-light border">Kembali</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa-solid fa-check me-1"></i> Proses & Terbitkan Sertifikat
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="fa-solid fa-eye me-2 text-success"></i>Visibilitas Direktori Publik</h6>
            </div>
            <div class="card-body p-0" style="max-height: 520px; overflow-y: auto;">
                <ul class="list-group list-group-flush">
                    @foreach($edisis as $ed)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div class="pe-2">
                                <div class="small fw-semibold">{{ $ed->nama_edisi }}</div>
                                <div class="text-muted" style="font-size: 11px;">{{ $ed->slug_edisi }}</div>
                            </div>
                            <form method="POST" action="{{ route('sertifikat.admin.edisi.toggle', $ed->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $ed->show_sertifikat_publik ? 'btn-success' : 'btn-outline-secondary' }}">
                                    {{ $ed->show_sertifikat_publik ? 'Tampil' : 'Sembunyi' }}
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
