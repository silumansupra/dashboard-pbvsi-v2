<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Direktori &amp; Validasi Sertifikat Resmi - PP. PBVSI</title>
    <link rel="shortcut icon" href="{{ asset('assets/sertifikat/logo/logo-pbvsi.png') }}">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { background: #f4f5f7; font-family: 'Inter', system-ui, sans-serif; color: #111827; }
        .pbvsi-hero { background: linear-gradient(135deg, #cc1f2d 0%, #8f111c 100%); color: #fff; padding: 38px 20px; }
        .event-card { transition: transform .15s ease, box-shadow .15s ease; border: 1px solid #e5e7eb; border-radius: 12px; }
        .event-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,.08); }
        .nav-pills .nav-link.active { background-color: #cc1f2d; }
        .nav-pills .nav-link { color: #374151; font-weight: 600; }
    </style>
</head>
<body>
@if(!$isEmbed)
<nav class="navbar navbar-light bg-white border-bottom px-3 py-2">
    <div class="container d-flex justify-content-between align-items-center">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-danger" href="{{ route('sertifikat.publik.index') }}">
            <img src="{{ asset('assets/sertifikat/logo/logo-pbvsi.png') }}" width="34" height="34" alt="PBVSI">
            <span>Sertifikat Resmi PBVSI</span>
        </a>
        <div class="d-flex gap-2">
            <a href="{{ route('login') }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-user-shield me-1"></i> Portal Wasit / Pelatih</a>
            <a href="https://pbvsi.or.id" class="btn btn-sm btn-outline-secondary">pbvsi.or.id</a>
        </div>
    </div>
</nav>

<section class="pbvsi-hero text-center">
    <div class="container" style="max-width: 820px;">
        <span class="badge bg-white text-danger mb-2 px-3 py-2 rounded-pill fw-semibold">DIREKTORI &amp; VALIDASI SERTIFIKAT RESMI</span>
        <h2 class="fw-bold mb-2">Persatuan Bolavoli Seluruh Indonesia</h2>
        <p class="mb-4 opacity-75">Pusat pencarian sertifikat kejuaraan, direktori sertifikasi Wasit &amp; Pelatih, serta pengecekan keaslian dokumen resmi PP. PBVSI.</p>

        <!-- Bar Validasi Cepat -->
        <form method="GET" action="{{ route('sertifikat.validasi') }}" class="bg-white rounded-3 p-2 shadow d-flex flex-column flex-sm-row gap-2">
            <input type="text" name="q" class="form-control border-0 shadow-none" placeholder="Masukkan Nomor Sertifikat atau UUID untuk cek keaslian..." required>
            <button type="submit" class="btn btn-danger px-4 fw-semibold text-nowrap">
                <i class="fa-solid fa-qrcode me-1"></i> Cek Keaslian
            </button>
        </form>
    </div>
</section>
@endif

<div class="container py-4">
    @if($isEmbed)
        <form method="GET" action="{{ route('sertifikat.validasi') }}" class="card border-0 shadow-sm mb-3">
            <div class="card-body p-2 d-flex flex-column flex-sm-row gap-2">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Masukkan Nomor Sertifikat atau UUID untuk cek keaslian..." required>
                <button type="submit" class="btn btn-danger btn-sm px-3 text-nowrap"><i class="fa-solid fa-qrcode me-1"></i> Cek Keaslian</button>
            </div>
        </form>
    @endif

    <!-- Statistik Ringkas -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
                <div class="small text-muted">Sertifikat Kejuaraan</div>
                <div class="fs-4 fw-bold text-danger">{{ number_format($stats['kejuaraan_certs'], 0, ',', '.') }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
                <div class="small text-muted">Wasit Tersertifikasi</div>
                <div class="fs-4 fw-bold text-info">{{ number_format($stats['wasit_certs'], 0, ',', '.') }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
                <div class="small text-muted">Pelatih Tersertifikasi</div>
                <div class="fs-4 fw-bold text-primary">{{ number_format($stats['pelatih_certs'], 0, ',', '.') }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
                <div class="small text-muted">Total Edisi &amp; Kursus</div>
                <div class="fs-4 fw-bold text-dark">{{ number_format($stats['total_kegiatan'], 0, ',', '.') }}</div>
            </div></div>
        </div>
    </div>

    <!-- Navigasi 2 Pilar Utama -->
    <ul class="nav nav-pills gap-2 mb-3">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'kejuaraan' ? 'active' : 'bg-white border' }}"
               href="{{ route('sertifikat.publik.index', ['tab' => 'kejuaraan', 'embed' => $isEmbed ? 1 : null]) }}">
                <i class="fa-solid fa-trophy me-1"></i> Sertifikat Kejuaraan ({{ $edisis->count() }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'sertifikasi' ? 'active' : 'bg-white border' }}"
               href="{{ route('sertifikat.publik.index', ['tab' => 'sertifikasi', 'embed' => $isEmbed ? 1 : null]) }}">
                <i class="fa-solid fa-graduation-cap me-1"></i> Sertifikasi Wasit &amp; Pelatih ({{ $kursusList->count() }})
            </a>
        </li>
    </ul>

    @if($tab === 'kejuaraan')
        <form method="GET" action="{{ route('sertifikat.publik.index') }}" class="card border-0 shadow-sm mb-4">
            <input type="hidden" name="tab" value="kejuaraan">
            @if($isEmbed)<input type="hidden" name="embed" value="1">@endif
            <div class="card-body row g-2 align-items-center">
                <div class="col-md-7">
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama kejuaraan...">
                </div>
                <div class="col-md-3">
                    <select name="tahun" class="form-select">
                        <option value="">Semua Tahun</option>
                        @foreach($tahunList as $th)
                            <option value="{{ $th }}" @selected($tahun == $th)>Tahun {{ $th }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-danger w-100"><i class="fa-solid fa-magnifying-glass me-1"></i> Cari</button>
                </div>
            </div>
        </form>

        <div class="row g-3 mb-5">
            @forelse($edisis as $ed)
                <div class="col-md-6 col-lg-4">
                    <div class="card event-card bg-white h-100 p-3 d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-start gap-3">
                            <img src="{{ $ed->logo_sertifikat_path ? asset($ed->logo_sertifikat_path) : asset('assets/sertifikat/logo/logo-pbvsi.png') }}"
                                 onerror="this.src='{{ asset('assets/sertifikat/logo/logo-pbvsi.png') }}'"
                                 style="width: 56px; height: 56px; object-fit: contain;" class="rounded border p-1 bg-light" alt="{{ $ed->nama_edisi }}">
                            <div>
                                <span class="badge bg-danger-subtle text-danger mb-1">Tahun {{ $ed->tahun }}</span>
                                <h6 class="fw-bold mb-1">{{ $ed->nama_edisi }}</h6>
                                <div class="small text-muted">{{ number_format($ed->sertifikat_terbit_count, 0, ',', '.') }} Sertifikat Terbit</div>
                            </div>
                        </div>
                        <div class="mt-3 pt-2 border-top d-flex justify-content-end">
                            <a href="{{ route('sertifikat.publik.show', ['slug' => $ed->slug_edisi, 'embed' => $isEmbed ? 1 : null]) }}"
                               class="btn btn-sm btn-danger px-3">
                                <i class="fa-solid fa-download me-1"></i> Buka Sertifikat
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card border-0 shadow-sm p-4 text-center text-muted">Belum ada edisi kejuaraan yang dipublikasikan.</div>
                </div>
            @endforelse
        </div>
    @else
        <form method="GET" action="{{ route('sertifikat.publik.index') }}" class="card border-0 shadow-sm mb-4">
            <input type="hidden" name="tab" value="sertifikasi">
            @if($isEmbed)<input type="hidden" name="embed" value="1">@endif
            <div class="card-body row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama kursus atau kota...">
                </div>
                <div class="col-md-3">
                    <select name="bidang" class="form-select">
                        <option value="">Semua Bidang (Wasit &amp; Pelatih)</option>
                        <option value="WASIT" @selected($bidang === 'WASIT')>Wasit</option>
                        <option value="PELATIH" @selected($bidang === 'PELATIH')>Pelatih</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="level" class="form-select">
                        <option value="">Semua Tingkatan Level</option>
                        @foreach($allLevels as $lvl)
                            <option value="{{ $lvl }}" @selected($level === $lvl)>{{ $lvl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-danger w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                </div>
            </div>
        </form>

        <div class="row g-3 mb-5">
            @forelse($kursusList as $k)
                <div class="col-md-6 col-lg-4">
                    <div class="card event-card bg-white h-100 p-3 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                <span class="badge {{ $k->bidang_kursus === 'WASIT' ? 'bg-info text-dark' : 'bg-primary' }}">{{ $k->bidang_kursus }}</span>
                                <span class="badge bg-dark">{{ $k->level_tingkat }}</span>
                                <span class="badge bg-light text-dark border">{{ $k->kategori_label }}</span>
                            </div>
                            <h6 class="fw-bold mb-1">{{ $k->nama_kegiatan }}</h6>
                            <div class="small text-muted mb-1"><i class="fa-solid fa-location-dot me-1"></i> {{ $k->lokasi_kursus ?: '-' }}</div>
                            <div class="small text-muted mb-1"><i class="fa-regular fa-calendar me-1"></i> {{ $k->tanggal_label ?: '-' }}</div>
                            <div class="small fw-semibold text-success">{{ number_format($k->sertifikats_count, 0, ',', '.') }} Sertifikat Tersertifikasi</div>
                        </div>
                        <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center">
                            <a href="{{ route('login') }}" class="small text-decoration-none">Login Unduh PDF</a>
                            <a href="{{ route('sertifikat.publik.kursus.show', ['id' => $k->id, 'embed' => $isEmbed ? 1 : null]) }}"
                               class="btn btn-sm btn-outline-danger px-3">
                                <i class="fa-solid fa-users me-1"></i> Lihat Direktori
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card border-0 shadow-sm p-4 text-center text-muted">Belum ada kegiatan kursus yang sesuai filter.</div>
                </div>
            @endforelse
        </div>
    @endif

    <!-- Panduan 3 Alur -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-circle-info text-danger me-2"></i>Panduan Layanan Sertifikat PBVSI</h5>
            <div class="row g-3 small">
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100 bg-light">
                        <div class="fw-bold text-danger mb-1">1. Peserta Kejuaraan</div>
                        <p class="text-muted mb-0">Pilih kejuaraan pada tab <strong>Sertifikat Kejuaraan</strong>, saring berdasarkan tim atau nama Anda, lalu unduh sertifikat PDF secara langsung.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100 bg-light">
                        <div class="fw-bold text-primary mb-1">2. Wasit &amp; Pelatih (Kursus)</div>
                        <p class="text-muted mb-0">Aktifkan akun lewat tautan WhatsApp panitia, lengkapi KTP &amp; pas foto 3x4, lalu setelah <strong>KYC VERIFIED &amp; LULUS</strong> silakan login untuk mengunduh sertifikat 2 halaman.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100 bg-light">
                        <div class="fw-bold text-success mb-1">3. Verifikasi Keaslian</div>
                        <p class="text-muted mb-0">Klub, instansi, atau panitia dapat memindai QR Code pada sertifikat atau memasukkan Nomor Sertifikat / UUID pada kolom cek keaslian di atas.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
