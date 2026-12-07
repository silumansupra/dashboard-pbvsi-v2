@extends('layouts.app')

@section('title', 'Portal Sertifikasi Wasit & Pelatih')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="fw-bold mb-1">Portal Sertifikasi Wasit &amp; Pelatih</h3>
        <p class="text-muted small mb-0">Kelola verifikasi data, riwayat kursus, dan unduh sertifikat resmi PP. PBVSI Anda.</p>
    </div>
    <a href="{{ route('profil.lengkapi') }}" class="btn btn-outline-primary btn-sm">
        <i class="fa-solid fa-id-card me-1"></i> Lengkapi / Perbarui Data &amp; KTP
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="{{ $user->avatar_url }}" class="rounded border" style="width: 60px; height: 76px; object-fit: cover;">
                    <div>
                        <h5 class="fw-bold mb-1">{{ $user->name }}</h5>
                        <div class="small text-muted">{{ $user->email }} &bull; {{ $user->phone ?: '-' }}</div>
                        <div class="mt-2">
                            @if($kycStatus === 'VERIFIED')
                                <span class="badge bg-success"><i class="fa-solid fa-shield-check me-1"></i> KYC VERIFIED</span>
                            @elseif($kycStatus === 'REJECTED')
                                <span class="badge bg-danger"><i class="fa-solid fa-circle-xmark me-1"></i> KYC DITOLAK</span>
                            @else
                                <span class="badge bg-warning text-dark"><i class="fa-regular fa-clock me-1"></i> KYC {{ $kycStatus }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                @if($kycStatus !== 'VERIFIED')
                    <div class="alert alert-warning small mb-0">
                        Sertifikat hanya dapat diunduh setelah data KTP &amp; pas foto 3x4 Anda berstatus <strong>VERIFIED</strong> oleh Admin PBVSI.
                        @if($user->profile?->rejection_reason)
                            <div class="mt-1 text-danger">Catatan: {{ $user->profile->rejection_reason }}</div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Status Lisensi Aktif</h6>
                <div class="row g-3">
                    @if($wasit)
                        <div class="col-sm-6">
                            <div class="border rounded p-3 h-100 bg-light">
                                <div class="small text-muted">Lisensi Wasit</div>
                                <div class="fs-5 fw-bold text-primary">{{ $wasit->tingkat_wasit ?: '-' }}</div>
                                <div class="small mt-1">Kategori: {{ $wasit->kategori_wasit === 'VOLI_PANTAI' ? 'Bolavoli Pantai' : 'Bolavoli Indoor' }}</div>
                                <div class="small text-muted">{{ $wasit->pengprov?->nama_pengprov ?: 'PP. PBVSI' }}</div>
                            </div>
                        </div>
                    @endif
                    @if($pelatih)
                        <div class="col-sm-6">
                            <div class="border rounded p-3 h-100 bg-light">
                                <div class="small text-muted">Lisensi Pelatih</div>
                                <div class="fs-5 fw-bold text-success">{{ $pelatih->tingkat_pelatih ?: '-' }}</div>
                                <div class="small mt-1">{{ $pelatih->pengprov?->nama_pengprov ?: 'PP. PBVSI' }}</div>
                            </div>
                        </div>
                    @endif
                    @if(!$wasit && !$pelatih)
                        <div class="col-12 text-muted small">Belum ada profil lisensi Wasit/Pelatih yang tercatat.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold">Riwayat Kegiatan Kursus &amp; Sertifikat</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kegiatan Kursus</th>
                    <th>Bidang / Level</th>
                    <th>Tanggal &amp; Lokasi</th>
                    <th>Kelulusan</th>
                    <th>Nomor Sertifikat</th>
                    <th class="text-end">Unduh Sertifikat</th>
                </tr>
            </thead>
            <tbody>
                @forelse($riwayatKursus as $rk)
                    @php
                        $k = $rk->kegiatan;
                        $cert = $sertifikatMap->get($rk->kegiatan_id);
                        $canDownload = $kycStatus === 'VERIFIED' && $rk->status_kelulusan === 'LULUS' && $cert && $cert->status_aktif;
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $k?->nama_kegiatan ?: '-' }}</div>
                            <div class="small text-muted">{{ $k?->materis->count() ?? 0 }} Materi ({{ $k?->total_jam ?? 0 }} Jam)</div>
                        </td>
                        <td>
                            <span class="badge bg-dark">{{ $k?->bidang_kursus }} &bull; {{ $k?->level_tingkat }}</span>
                            <div class="small text-muted mt-1">{{ $k?->kategori_label }}</div>
                        </td>
                        <td class="small">
                            <div>{{ $k?->tanggal_label ?: '-' }}</div>
                            <div class="text-muted">{{ $k?->lokasi_kursus ?: '-' }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $rk->status_kelulusan === 'LULUS' ? 'bg-success' : ($rk->status_kelulusan === 'TIDAK_LULUS' ? 'bg-danger' : 'bg-secondary') }}">
                                {{ $rk->status_kelulusan }}
                            </span>
                        </td>
                        <td class="small">
                            @if($cert)
                                <code>{{ $cert->nomor_sertifikat }}</code>
                            @else
                                <span class="text-muted">Belum diterbitkan</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($canDownload)
                                <a href="{{ route('sertifikasi.portal.download', $cert->id) }}" class="btn btn-sm btn-primary">
                                    <i class="fa-solid fa-download me-1"></i> Download PDF (2 Hal)
                                </a>
                            @elseif($kycStatus !== 'VERIFIED')
                                <span class="badge bg-light text-dark border">Menunggu KYC VERIFIED</span>
                            @elseif($rk->status_kelulusan !== 'LULUS')
                                <span class="badge bg-light text-dark border">Menunggu Status LULUS</span>
                            @else
                                <span class="badge bg-light text-dark border">Menunggu Penerbitan Admin</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Anda belum terdaftar pada kegiatan kursus sertifikasi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
