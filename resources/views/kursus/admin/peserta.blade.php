@extends('layouts.app')

@section('title', 'Data Peserta Kursus Wasit & Pelatih')

@section('content')
<div class="breadcrumb-custom">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('kursus.admin.index') }}">Manajemen Kursus/Pelatihan</a></li>
            <li class="breadcrumb-item active" aria-current="page">Data Peserta Kursus</li>
        </ol>
    </nav>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="fw-bold mb-1">Data Peserta Kursus / Pelatihan</h3>
        <p class="text-muted small mb-0">Filter peserta berdasarkan kegiatan kursus, bidang Wasit/Pelatih, status aktivasi WA, KYC, dan kelulusan.</p>
    </div>
    <a href="{{ route('kursus.admin.index') }}" class="btn btn-outline-primary btn-sm">
        <i class="fa-solid fa-graduation-cap me-1"></i> Data Kursus/Pelatihan
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Total Peserta</div><div class="fs-4 fw-bold">{{ $stats['total'] }}</div></div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Sudah Aktivasi Akun</div><div class="fs-4 fw-bold text-primary">{{ $stats['claimed'] }}</div></div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">KYC Verified</div><div class="fs-4 fw-bold text-info">{{ $stats['verified'] }}</div></div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Dinyatakan Lulus</div><div class="fs-4 fw-bold text-success">{{ $stats['lulus'] }}</div></div></div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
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
                <select name="bidang" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="WASIT" @selected(request('bidang') === 'WASIT')>Wasit</option>
                    <option value="PELATIH" @selected(request('bidang') === 'PELATIH')>Pelatih</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Kelulusan</label>
                <select name="kelulusan" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="PENDING" @selected(request('kelulusan') === 'PENDING')>PENDING</option>
                    <option value="LULUS" @selected(request('kelulusan') === 'LULUS')>LULUS</option>
                    <option value="TIDAK_LULUS" @selected(request('kelulusan') === 'TIDAK_LULUS')>TIDAK LULUS</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Cari Peserta</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Nama, NIK, HP...">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                <a href="{{ route('kursus.admin.peserta.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Peserta</th>
                    <th>Kegiatan Kursus</th>
                    <th>Asal Daerah &amp; Kontak</th>
                    <th>Aktivasi &amp; KYC</th>
                    <th>Kelulusan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pesertas as $p)
                    @php
                        $kyc = strtoupper((string) ($p->user?->profile?->verification_status ?: 'UNVERIFIED'));
                        $cert = $sertifikatMap->get($p->kegiatan_id . '-' . $p->user_id);
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ $p->user?->avatar_path ? $p->user->avatar_url : asset('assets/images/no-user.svg') }}" onerror="this.onerror=null;this.src='{{ asset('assets/images/no-user.svg') }}';" class="rounded border" style="width: 36px; height: 44px; object-fit: cover;">
                                <div>
                                    <div class="fw-semibold">{{ $p->user?->name ?: '-' }}</div>
                                    <div class="text-muted">{{ $p->user?->profile?->nik ?: ($p->nik_import ?: '-') }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <a href="{{ route('kursus.admin.show', $p->kegiatan_id) }}" class="fw-semibold text-decoration-none">
                                {{ Str::limit($p->kegiatan?->nama_kegiatan, 45) }}
                            </a>
                            <div class="mt-1">
                                <span class="badge {{ $p->kegiatan?->bidang_kursus === 'WASIT' ? 'bg-info text-dark' : 'bg-primary' }}">{{ $p->kegiatan?->bidang_kursus }}</span>
                                <span class="badge bg-dark">{{ $p->kegiatan?->level_tingkat }}</span>
                            </div>
                        </td>
                        <td>
                            <div>{{ $p->asal_daerah ?: '-' }}</div>
                            <div class="text-muted">{{ $p->user?->phone ?: ($p->no_hp_import ?: '-') }}</div>
                        </td>
                        <td>
                            @if($p->claimed_at)
                                <span class="badge bg-success">Sudah Aktivasi</span>
                            @else
                                <span class="badge bg-warning text-dark">Belum Aktivasi</span>
                            @endif
                            <div class="mt-1">
                                <span class="badge {{ $kyc === 'VERIFIED' ? 'bg-primary' : ($kyc === 'REJECTED' ? 'bg-danger' : 'bg-secondary') }}">KYC: {{ $kyc }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $p->status_kelulusan === 'LULUS' ? 'bg-success' : ($p->status_kelulusan === 'TIDAK_LULUS' ? 'bg-danger' : 'bg-secondary') }}">
                                {{ $p->status_kelulusan }}
                            </span>
                            @if($cert)
                                <div class="text-success mt-1" style="font-size: 11px;">{{ $cert->nomor_sertifikat }}</div>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <button type="button" class="btn btn-sm btn-primary btn-detail-peserta" data-url="{{ route('kursus.admin.peserta.detail', $p->id) }}">
                                    <i class="fa-regular fa-id-card me-1"></i> Detail
                                </button>
                                <a href="{{ route('kursus.admin.peserta.wa', [$p->kegiatan_id, $p->id]) }}" target="_blank" class="btn btn-sm btn-success" title="Kirim Link Aktivasi WA">
                                    <i class="fa-brands fa-whatsapp"></i>
                                </a>
                                <a href="{{ $cert ? route('sertifikat.admin.pdf', $cert->id) : route('kursus.admin.peserta.preview_pdf', [$p->kegiatan_id, $p->id]) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="Preview PDF">
                                    <i class="fa-regular fa-file-pdf"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada data peserta yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($pesertas->hasPages())
        <div class="card-footer bg-white">{{ $pesertas->links() }}</div>
    @endif
</div>

<!-- Modal Detail Peserta (Wasit / Pelatih) -->
<div class="modal fade" id="modalDetailPeserta" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Detail Peserta Kursus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailPesertaBody">
                <div class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-1"></i> Memuat data...</div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const detailModalEl = document.getElementById('modalDetailPeserta');
    const detailModal = new bootstrap.Modal(detailModalEl);
    const detailBody = document.getElementById('detailPesertaBody');
    const csrfToken = '{{ csrf_token() }}';

    document.querySelectorAll('.btn-detail-peserta').forEach(btn => {
        btn.addEventListener('click', async function () {
            detailBody.innerHTML = '<div class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-1"></i> Memuat data...</div>';
            detailModal.show();

            try {
                const res = await fetch(this.dataset.url);
                const d = await res.json();

                let lisensiHtml = '';
                if (d.wasit) {
                    lisensiHtml += `<div class="p-2 border rounded bg-light mb-2"><strong>Lisensi Wasit:</strong> ${d.wasit.tingkat || '-'} (${d.wasit.kategori || '-'})<br><small class="text-muted">Catatan/Pengalaman: ${d.wasit.catatan || '-'}</small></div>`;
                }
                if (d.pelatih) {
                    lisensiHtml += `<div class="p-2 border rounded bg-light mb-2"><strong>Lisensi Pelatih:</strong> ${d.pelatih.tingkat || '-'}</div>`;
                }

                let metaHtml = '';
                if (d.metadata && Object.keys(d.metadata).length > 0) {
                    metaHtml = '<div class="small text-muted mt-2">' + Object.entries(d.metadata).map(([k, v]) => `<span class="me-3"><strong>${k}:</strong> ${v || '-'}</span>`).join('') + '</div>';
                }

                detailBody.innerHTML = `
                    <div class="row g-3">
                        <div class="col-md-4 text-center">
                            <img src="${d.avatar_url}" class="rounded border mb-2" style="width: 120px; height: 155px; object-fit: cover;">
                            <div class="fw-bold">${d.nama}</div>
                            <div class="small text-muted">${d.username}</div>
                            <div class="mt-2">
                                <span class="badge ${d.verification_status === 'VERIFIED' ? 'bg-success' : 'bg-warning text-dark'}">KYC: ${d.verification_status}</span>
                            </div>
                            ${d.ktp_url ? `<div class="mt-3"><div class="small text-muted mb-1">Foto KTP</div><a href="${d.ktp_url}" target="_blank"><img src="${d.ktp_url}" class="img-fluid rounded border" style="max-height: 110px;"></a></div>` : '<div class="mt-2 small text-muted">Foto KTP belum diunggah</div>'}
                        </div>
                        <div class="col-md-8">
                            <h6 class="fw-bold text-primary mb-2">${d.nama_kegiatan}</h6>
                            <table class="table table-sm table-bordered small mb-3">
                                <tr><th style="width:34%;">NIK</th><td>${d.nik}</td></tr>
                                <tr><th>Tempat, Tgl Lahir</th><td>${d.tempat_lahir}, ${d.tanggal_lahir}</td></tr>
                                <tr><th>Jenis Kelamin</th><td>${d.jenis_kelamin}</td></tr>
                                <tr><th>Asal Daerah</th><td>${d.asal_daerah}</td></tr>
                                <tr><th>No. HP / WA</th><td>${d.phone}</td></tr>
                                <tr><th>Email Akun</th><td>${d.email}</td></tr>
                                <tr><th>Alamat</th><td>${d.alamat}</td></tr>
                                <tr><th>Status Aktivasi</th><td>${d.claimed_at ? 'Aktif (' + d.claimed_at + ')' : 'Belum Aktivasi'}</td></tr>
                                <tr><th>Sertifikat</th><td>${d.sertifikat ? '<strong>' + d.sertifikat.nomor + '</strong>' : 'Belum diterbitkan'}</td></tr>
                            </table>
                            ${lisensiHtml}
                            ${metaHtml}
                            <form method="POST" action="${d.kelulusan_url}" class="border rounded p-2 bg-light mt-3">
                                <input type="hidden" name="_token" value="${csrfToken}">
                                <div class="row g-2 align-items-end">
                                    <div class="col-sm-4">
                                        <label class="form-label small mb-1">Status Kelulusan</label>
                                        <select name="status_kelulusan" class="form-select form-select-sm">
                                            <option value="PENDING" ${d.status_kelulusan === 'PENDING' ? 'selected' : ''}>PENDING</option>
                                            <option value="LULUS" ${d.status_kelulusan === 'LULUS' ? 'selected' : ''}>LULUS</option>
                                            <option value="TIDAK_LULUS" ${d.status_kelulusan === 'TIDAK_LULUS' ? 'selected' : ''}>TIDAK LULUS</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-3">
                                        <label class="form-label small mb-1">Nilai Akhir</label>
                                        <input type="number" step="0.01" name="nilai_akhir" value="${d.nilai_akhir ?? ''}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-sm-5 d-flex gap-1">
                                        <button type="submit" class="btn btn-sm btn-primary w-100">Simpan Status</button>
                                    </div>
                                </div>
                            </form>
                            <div class="d-flex flex-wrap gap-2 mt-3">
                                <a href="${d.wa_url}" target="_blank" class="btn btn-sm btn-success"><i class="fa-brands fa-whatsapp me-1"></i> Kirim Link Aktivasi WA</a>
                                <a href="${d.sertifikat ? d.sertifikat.pdf_url : d.preview_draft_url}" target="_blank" class="btn btn-sm btn-outline-dark"><i class="fa-regular fa-file-pdf me-1"></i> Preview Sertifikat PDF</a>
                            </div>
                        </div>
                    </div>
                `;
            } catch (e) {
                detailBody.innerHTML = '<div class="alert alert-danger">Gagal memuat detail peserta.</div>';
            }
        });
    });
</script>
@endpush
