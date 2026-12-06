<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Direktori Sertifikat Resmi - PP. PBVSI</title>
    <link rel="shortcut icon" href="{{ asset('assets/sertifikat/logo/logo-pbvsi.png') }}">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { background: #f4f5f7; font-family: 'Inter', system-ui, sans-serif; color: #111827; }
        .pbvsi-hero { background: linear-gradient(135deg, #cc1f2d 0%, #9e1520 100%); color: #fff; padding: 36px 20px; }
        .event-card { transition: transform .15s ease, box-shadow .15s ease; border: 1px solid #e5e7eb; border-radius: 12px; }
        .event-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,.08); }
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
        <a href="https://pbvsi.or.id" class="btn btn-sm btn-outline-secondary">pbvsi.or.id</a>
    </div>
</nav>

<section class="pbvsi-hero text-center">
    <div class="container">
        <span class="badge bg-white text-danger mb-2 px-3 py-2 rounded-pill fw-semibold">DIREKTORI SERTIFIKAT RESMI</span>
        <h2 class="fw-bold mb-2">Persatuan Bolavoli Seluruh Indonesia</h2>
        <p class="mb-0 opacity-75">Cari dan unduh sertifikat resmi Pemain, Pelatih, Wasit, Official, dan Panitia kegiatan PBVSI.</p>
    </div>
</section>
@endif

<div class="container py-4">
    <form method="GET" action="{{ route('sertifikat.publik.index') }}" class="card border-0 shadow-sm mb-4">
        @if($isEmbed)<input type="hidden" name="embed" value="1">@endif
        <div class="card-body row g-2 align-items-center">
            <div class="col-md-7">
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama kejuaraan atau kegiatan...">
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

    <div class="row g-3">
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
                <div class="alert alert-light border text-center py-5 text-muted">Belum ada kejuaraan atau kegiatan yang tersedia.</div>
            </div>
        @endforelse
    </div>
</div>
</body>
</html>
