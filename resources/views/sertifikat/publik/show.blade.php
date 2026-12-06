<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sertifikat {{ $edisi->nama_edisi }} - PP. PBVSI</title>
    <link rel="shortcut icon" href="{{ asset('assets/sertifikat/logo/logo-pbvsi.png') }}">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { background: #f4f5f7; font-family: 'Inter', system-ui, sans-serif; color: #111827; }
    </style>
</head>
<body>
@if(!$isEmbed)
<nav class="navbar navbar-light bg-white border-bottom px-3 py-2">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-danger" href="{{ route('sertifikat.publik.index') }}">
            <img src="{{ asset('assets/sertifikat/logo/logo-pbvsi.png') }}" width="34" height="34" alt="PBVSI">
            <span>Sertifikat Resmi PBVSI</span>
        </a>
        <a href="{{ route('sertifikat.publik.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Semua Event
        </a>
    </div>
</nav>
@endif

<div class="container py-4">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ $edisi->logo_sertifikat_path ? asset($edisi->logo_sertifikat_path) : asset('assets/sertifikat/logo/logo-pbvsi.png') }}"
                     onerror="this.src='{{ asset('assets/sertifikat/logo/logo-pbvsi.png') }}'"
                     style="width: 64px; height: 64px; object-fit: contain;" alt="{{ $edisi->nama_edisi }}">
                <div>
                    <h4 class="fw-bold mb-1">{{ $edisi->nama_edisi }}</h4>
                    <div class="text-muted small">Tahun {{ $edisi->tahun }} &bull; Total {{ number_format($sertifikats->total(), 0, ',', '.') }} sertifikat ditemukan</div>
                </div>
            </div>
            @if($isEmbed)
                <a href="{{ route('sertifikat.publik.index', ['embed' => 1]) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Daftar
                </a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('sertifikat.publik.show', $edisi->slug_edisi) }}" class="card border-0 shadow-sm mb-4">
        @if($isEmbed)<input type="hidden" name="embed" value="1">@endif
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Pilih Tim / Instansi</label>
                <select name="tim" class="form-select">
                    <option value="">-- Semua Tim / Instansi --</option>
                    @foreach($timList as $t)
                        <option value="{{ $t->asal_instansi_tim }}" @selected(request('tim') === $t->asal_instansi_tim)>
                            {{ $t->equipe ? $t->equipe . ' - ' : '' }}{{ $t->asal_instansi_tim }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Kategori / Peran</label>
                <select name="tipe" class="form-select">
                    <option value="">-- Semua Kategori --</option>
                    @foreach($tipeList as $tp)
                        <option value="{{ $tp }}" @selected(request('tipe') === $tp)>{{ $tp }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Cari Nama</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama penerima...">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-danger w-100"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
                <a href="{{ route('sertifikat.publik.show', ['slug' => $edisi->slug_edisi, 'embed' => $isEmbed ? 1 : null]) }}" class="btn btn-light border">Reset</a>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <ul class="list-group list-group-flush">
            @forelse($sertifikats as $item)
                <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                    <div>
                        <div class="fw-bold">{{ $item->nama_penerima }}</div>
                        <div class="small text-muted">
                            <span class="badge bg-primary-subtle text-primary me-1">{{ $item->penerima_tipe }}</span>
                            @if($item->jabatan_peran) {{ $item->jabatan_peran }} &bull; @endif
                            {{ $item->asal_instansi_tim ?: 'PP. PBVSI' }}
                            @if($item->predikat) &bull; <strong class="text-dark">{{ $item->predikat }}</strong> @endif
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('sertifikat.validasi.uuid', $item->uuid_verifikasi) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="fa-solid fa-qrcode me-1"></i> Validasi
                        </a>
                        <a href="{{ route('sertifikat.publik.download', $item->uuid_verifikasi) }}" target="_blank" class="btn btn-sm btn-danger">
                            <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
                        </a>
                    </div>
                </li>
            @empty
                <li class="list-group-item text-center py-5 text-muted">Tidak ada data sertifikat yang cocok dengan filter.</li>
            @endforelse
        </ul>
        @if($sertifikats->hasPages())
            <div class="card-footer bg-white">
                {{ $sertifikats->links() }}
            </div>
        @endif
    </div>
</div>
</body>
</html>
