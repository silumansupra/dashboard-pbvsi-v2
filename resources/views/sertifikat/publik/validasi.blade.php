<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Validasi Sertifikat Resmi - PP. PBVSI</title>
    <link rel="shortcut icon" href="{{ asset('assets/sertifikat/logo/logo-pbvsi.png') }}">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 680px;">
    <div class="text-center mb-4">
        <img src="{{ asset('assets/sertifikat/logo/logo-pbvsi.png') }}" style="width: 88px;" class="mb-3" alt="PBVSI">
        <h3 class="fw-bold mb-1">Validasi Keaslian Sertifikat</h3>
        <p class="text-muted small mb-0">Persatuan Bolavoli Seluruh Indonesia (PP. PBVSI)</p>
    </div>

    @if($sertifikat && $sertifikat->status_aktif)
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="bg-success text-white px-4 py-3 d-flex align-items-center gap-2">
                <i class="fa-solid fa-circle-check fa-lg"></i>
                <div>
                    <div class="fw-bold">SERTIFIKAT VALID & TERDAFTAR</div>
                    <div class="small opacity-75">Terverifikasi dalam sistem resmi PBVSI</div>
                </div>
            </div>
            <div class="card-body p-4">
                <table class="table table-borderless mb-0">
                    <tr>
                        <th class="text-muted small ps-0" style="width: 38%;">Nomor Sertifikat</th>
                        <td class="fw-semibold">{{ $sertifikat->nomor_sertifikat }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted small ps-0">Nama Penerima</th>
                        <td class="fw-bold fs-5 text-dark">{{ $sertifikat->nama_penerima }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted small ps-0">Kategori / Peran</th>
                        <td>
                            <span class="badge bg-primary-subtle text-primary">{{ $sertifikat->penerima_tipe }}</span>
                            {{ $sertifikat->jabatan_peran }}
                        </td>
                    </tr>
                    <tr>
                        <th class="text-muted small ps-0">Tim / Instansi</th>
                        <td>{{ $sertifikat->asal_instansi_tim ?: '-' }} {{ $sertifikat->provinsi_nama ? '(' . $sertifikat->provinsi_nama . ')' : '' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted small ps-0">Kegiatan / Turnamen</th>
                        <td>{{ $sertifikat->edisi?->nama_edisi ?: ($sertifikat->kegiatanKursus?->nama_kegiatan ?: ($sertifikat->template?->nama_template ?? '-')) }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted small ps-0">Predikat</th>
                        <td><span class="badge bg-warning-subtle text-dark">{{ $sertifikat->predikat ?: 'PESERTA' }}</span></td>
                    </tr>
                    <tr>
                        <th class="text-muted small ps-0">Tanggal Terbit</th>
                        <td>{{ $sertifikat->tanggal_terbit?->format('d F Y') }}</td>
                    </tr>
                </table>

                <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <a href="{{ route('sertifikat.publik.index') }}" class="btn btn-light border btn-sm">Direktori Sertifikat</a>
                    @if(!empty($sertifikat->kegiatan_kursus_id))
                        <a href="{{ route('sertifikasi.portal') }}" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-right-to-bracket me-1"></i> Login Portal Wasit / Pelatih untuk Unduh PDF
                        </a>
                    @else
                        <a href="{{ route('sertifikat.publik.download', $sertifikat->uuid_verifikasi) }}" target="_blank" class="btn btn-danger">
                            <i class="fa-solid fa-file-pdf me-1"></i> Unduh PDF Sertifikat
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-body p-5 text-center">
                <i class="fa-solid fa-circle-xmark text-danger fa-3x mb-3"></i>
                <h5 class="fw-bold">Sertifikat Tidak Ditemukan / Tidak Aktif</h5>
                <p class="text-muted small mb-4">Kode verifikasi tidak terdaftar atau sertifikat telah dinonaktifkan.</p>
                <a href="{{ route('sertifikat.publik.index') }}" class="btn btn-outline-secondary btn-sm">Kembali ke Direktori Sertifikat</a>
            </div>
        </div>
    @endif

    <div class="text-center text-muted small mt-4">&copy; {{ date('Y') }} PP. PBVSI &mdash; pbvsi.or.id</div>
</div>
</body>
</html>
