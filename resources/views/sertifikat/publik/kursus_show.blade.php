<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $kegiatan->nama_kegiatan }} - Direktori Sertifikasi PBVSI</title>
    <link rel="shortcut icon" href="{{ asset('assets/sertifikat/logo/logo-pbvsi.png') }}">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="bg-light">
@if(!$isEmbed)
<nav class="navbar navbar-light bg-white border-bottom px-3 py-2">
    <div class="container d-flex justify-content-between align-items-center">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-danger" href="{{ route('sertifikat.publik.index', ['tab' => 'sertifikasi']) }}">
            <img src="{{ asset('assets/sertifikat/logo/logo-pbvsi.png') }}" width="34" height="34" alt="PBVSI">
            <span>Direktori Sertifikasi PBVSI</span>
        </a>
        <a href="{{ route('login') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-right-to-bracket me-1"></i> Login Portal Wasit / Pelatih</a>
    </div>
</nav>
@endif

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <a href="{{ route('sertifikat.publik.index', ['tab' => 'sertifikasi', 'embed' => $isEmbed ? 1 : null]) }}" class="text-decoration-none small text-muted">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Direktori Sertifikasi
            </a>
            <h4 class="fw-bold mt-2 mb-1">{{ $kegiatan->nama_kegiatan }}</h4>
            <div class="small text-muted">
                <span class="badge {{ $kegiatan->bidang_kursus === 'WASIT' ? 'bg-info text-dark' : 'bg-primary' }}">{{ $kegiatan->bidang_kursus }}</span>
                <span class="badge bg-dark">{{ $kegiatan->level_tingkat }}</span>
                <span class="ms-2">{{ $kegiatan->lokasi_kursus ?: '-' }} &bull; {{ $kegiatan->tanggal_label ?: '-' }}</span>
            </div>
        </div>
        <a href="{{ route('sertifikasi.portal') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-download me-1"></i> Login untuk Unduh Sertifikat PDF
        </a>
    </div>

    <form method="GET" class="card border-0 shadow-sm mb-3">
        @if($isEmbed)<input type="hidden" name="embed" value="1">@endif
        <div class="card-body row g-2 align-items-center">
            <div class="col-md-10">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama pemegang sertifikat, daerah, atau nomor sertifikat...">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-danger btn-sm w-100"><i class="fa-solid fa-magnifying-glass me-1"></i> Cari</button>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Nomor Sertifikat</th>
                        <th>Nama Pemegang Sertifikat</th>
                        <th>Asal Daerah / Pengprov</th>
                        <th>Predikat / Level</th>
                        <th>Tanggal Terbit</th>
                        <th class="text-end">Validasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sertifikats as $s)
                        <tr>
                            <td><code>{{ $s->nomor_sertifikat }}</code></td>
                            <td class="fw-semibold">{{ $s->nama_penerima }}</td>
                            <td>{{ $s->asal_instansi_tim ?: '-' }}</td>
                            <td>{{ $s->jabatan_peran }}</td>
                            <td>{{ $s->tanggal_terbit?->format('d M Y') }}</td>
                            <td class="text-end">
                                <a href="{{ route('sertifikat.validasi.uuid', $s->uuid_verifikasi) }}" target="_blank" class="btn btn-sm btn-outline-success">
                                    <i class="fa-solid fa-qrcode me-1"></i> Cek Validasi
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada sertifikat aktif yang diterbitkan pada kegiatan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($sertifikats->hasPages())
            <div class="card-footer bg-white">{{ $sertifikats->links() }}</div>
        @endif
    </div>
</div>
</body>
</html>
