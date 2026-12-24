@extends('layouts.app')

@section('title', $kegiatan->nama_kegiatan)

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
    #modalTerbitkanSertifikat .select2-container { width: 100% !important; }
    .select2-container--bootstrap-5 .select2-dropdown { z-index: 1065; }
</style>
@endpush

@section('content')
<div class="breadcrumb-custom">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('kursus.admin.index') }}">Sertifikasi Wasit & Pelatih</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ Str::limit($kegiatan->nama_kegiatan, 45) }}</li>
        </ol>
    </nav>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <span class="badge {{ $kegiatan->bidang_kursus === 'WASIT' ? 'bg-info text-dark' : 'bg-primary' }}">{{ $kegiatan->bidang_kursus }}</span>
        <span class="badge bg-dark">{{ $kegiatan->level_tingkat }}</span>
        <span class="badge bg-secondary">{{ $kegiatan->kategori_label }}</span>
        <h3 class="fw-bold mt-2 mb-1">{{ $kegiatan->nama_kegiatan }}</h3>
        <div class="text-muted small">
            <i class="fa-solid fa-location-dot me-1"></i> {{ $kegiatan->lokasi_kursus ?: '-' }}
            &bull; <i class="fa-regular fa-calendar ms-1 me-1"></i> {{ $kegiatan->tanggal_label ?: '-' }}
            &bull; <i class="fa-solid fa-clock ms-1 me-1"></i> {{ $kegiatan->total_jam }} Jam Pelajaran ({{ $kegiatan->materis->count() }} Materi)
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalImportCsv">
            <i class="fa-solid fa-file-csv me-1"></i> Import CSV Peserta
        </button>
        <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahEksisting">
            <i class="fa-solid fa-address-book me-1"></i> Pilih Master {{ $kegiatan->bidang_kursus === 'WASIT' ? 'Wasit' : 'Pelatih' }}
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahPeserta">
            <i class="fa-solid fa-user-plus me-1"></i> Tambah Peserta Baru
        </button>
        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalTerbitkanSertifikat">
            <i class="fa-solid fa-certificate me-1"></i> Terbitkan Sertifikat (Lulus)
        </button>
    </div>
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
        <div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Status Lulus</div><div class="fs-4 fw-bold text-success">{{ $stats['lulus'] }}</div></div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Sertifikat Terbit</div><div class="fs-4 fw-bold text-info">{{ $stats['terbit'] }}</div></div></div>
    </div>
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabPeserta" type="button">
            <i class="fa-solid fa-users me-1"></i> Daftar Peserta ({{ $stats['total'] }})
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabMateri" type="button">
            <i class="fa-solid fa-book me-1"></i> Materi Kursus &amp; Jam ({{ $kegiatan->materis->count() }})
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabPengajar" type="button">
            <i class="fa-solid fa-signature me-1"></i> Staf Pengajar &amp; TTD ({{ count($kegiatan->narasumber ?? []) }})
        </button>
    </li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tabPeserta">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body py-2">
                <form method="GET" class="row g-2 align-items-center">
                    <div class="col-md-4">
                        <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama, NIK, HP, daerah...">
                    </div>
                    <div class="col-md-3">
                        <select name="klaim" class="form-select form-select-sm">
                            <option value="">Semua Status Aktivasi</option>
                            <option value="claimed" @selected(request('klaim') === 'claimed')>Sudah Aktivasi</option>
                            <option value="unclaimed" @selected(request('klaim') === 'unclaimed')>Belum Aktivasi</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="kelulusan" class="form-select form-select-sm">
                            <option value="">Semua Kelulusan</option>
                            <option value="PENDING" @selected(request('kelulusan') === 'PENDING')>PENDING</option>
                            <option value="LULUS" @selected(request('kelulusan') === 'LULUS')>LULUS</option>
                            <option value="TIDAK_LULUS" @selected(request('kelulusan') === 'TIDAK_LULUS')>TIDAK LULUS</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-1">
                        <button class="btn btn-sm btn-primary w-100">Filter</button>
                        <a href="{{ route('kursus.admin.show', $kegiatan->id) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <form method="POST" action="{{ route('kursus.admin.peserta.bulk_kelulusan', $kegiatan->id) }}">
            @csrf
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <select name="status_kelulusan" class="form-select form-select-sm" style="width: auto;">
                            <option value="LULUS">Set Terpilih: LULUS</option>
                            <option value="TIDAK_LULUS">Set Terpilih: TIDAK LULUS</option>
                            <option value="PENDING">Set Terpilih: PENDING</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Terapkan Massal</button>
                        <button type="button" id="btnBulkKirimEmail" class="btn btn-sm btn-outline-info" data-url="{{ route('kursus.admin.peserta.bulk_email', $kegiatan->id) }}" title="Kirim email link aktivasi ke peserta terpilih atau semua yang memiliki email asli">
                            <i class="fa-solid fa-envelope me-1"></i> Bulk Kirim Email
                        </button>
                    </div>
                    <div class="small text-muted">Syarat download peserta: <strong>KYC VERIFIED</strong> &amp; <strong>LULUS</strong></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 32px;"><input type="checkbox" id="checkAllPeserta"></th>
                                <th>Peserta</th>
                                <th>NIK &amp; Daerah</th>
                                <th>Kontak / Email</th>
                                <th>Aktivasi &amp; KYC</th>
                                <th>Kelulusan</th>
                                <th>Sertifikat</th>
                                <th class="text-end">Aksi WA / Aktivasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pesertas as $p)
                                @php
                                    $kyc = strtoupper((string) ($p->user?->profile?->verification_status ?: 'UNVERIFIED'));
                                    $cert = $sertifikatMap->get($p->user_id);
                                    $aktivasiUrl = $p->activation_token ? route('sertifikasi.aktivasi', $p->activation_token) : null;
                                @endphp
                                <tr>
                                    <td><input type="checkbox" name="peserta_ids[]" value="{{ $p->id }}" class="peserta-check"></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="{{ $p->user?->avatar_path ? $p->user->avatar_url : asset('assets/images/no-user.svg') }}" onerror="this.onerror=null;this.src='{{ asset('assets/images/no-user.svg') }}';" class="rounded border" style="width: 36px; height: 44px; object-fit: cover;">
                                            <div>
                                                <div class="fw-semibold">{{ $p->user?->name ?: '-' }}</div>
                                                <div class="text-muted">{{ $p->user?->username }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div><code>{{ $p->user?->profile?->nik ?: ($p->nik_import ?: '-') }}</code></div>
                                        <div class="text-muted">{{ $p->asal_daerah ?: '-' }}</div>
                                    </td>
                                    <td>
                                        <div>{{ $p->user?->phone ?: ($p->no_hp_import ?: '-') }}</div>
                                        <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                                            <span class="{{ $p->has_real_email ? 'text-muted' : 'text-danger' }}">
                                                {{ $p->resolved_email ?: '-' }}
                                            </span>
                                            @if(!$p->has_real_email)
                                                <span class="badge bg-warning text-dark" style="font-size: 10px;">Placeholder</span>
                                            @endif
                                            <button type="button"
                                                class="btn btn-xs btn-link p-0 ms-1 text-primary btn-edit-email"
                                                data-action="{{ route('kursus.admin.peserta.update_email', [$kegiatan->id, $p->id]) }}"
                                                data-name="{{ $p->user?->name ?? 'Peserta' }}"
                                                data-email="{{ $p->resolved_email ?? '' }}"
                                                data-is-placeholder="{{ $p->has_real_email ? '0' : '1' }}"
                                                title="Edit Email Peserta">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td>
                                        @if($p->claimed_at)
                                            <span class="badge bg-success">Sudah Aktivasi</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Belum Aktivasi</span>
                                        @endif
                                        <div class="mt-1">
                                            <span class="badge {{ $kyc === 'VERIFIED' ? 'bg-primary' : ($kyc === 'REJECTED' ? 'bg-danger' : 'bg-secondary') }}">
                                                KYC: {{ $kyc }}
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $p->status_kelulusan === 'LULUS' ? 'bg-success' : ($p->status_kelulusan === 'TIDAK_LULUS' ? 'bg-danger' : 'bg-secondary') }}">
                                            {{ $p->status_kelulusan }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($cert)
                                            <div class="fw-semibold text-success">{{ $cert->nomor_sertifikat }}</div>
                                            <a href="{{ route('sertifikat.admin.pdf', $cert->id) }}" target="_blank" class="btn btn-sm btn-outline-dark mt-1">
                                                <i class="fa-regular fa-file-pdf me-1"></i> Preview PDF (2 Hal)
                                            </a>
                                        @else
                                            <span class="text-muted d-block">Belum terbit</span>
                                            <a href="{{ route('kursus.admin.peserta.preview_pdf', [$kegiatan->id, $p->id]) }}" target="_blank" class="btn btn-sm btn-outline-primary mt-1">
                                                <i class="fa-regular fa-eye me-1"></i> Preview Draft PDF
                                            </a>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            @if($p->status_kelulusan === 'LULUS')
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-warning toggle-kelulusan-btn"
                                                    data-url="{{ route('kursus.admin.peserta.kelulusan', [$kegiatan->id, $p->id]) }}"
                                                    data-status="TIDAK_LULUS"
                                                    data-name="{{ $p->user->name ?? 'Peserta' }}"
                                                    title="Ubah menjadi Tidak Lulus">
                                                    <i class="fa-solid fa-xmark me-1"></i> Tidak Lulus
                                                </button>
                                            @else
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-success toggle-kelulusan-btn"
                                                    data-url="{{ route('kursus.admin.peserta.kelulusan', [$kegiatan->id, $p->id]) }}"
                                                    data-status="LULUS"
                                                    data-name="{{ $p->user->name ?? 'Peserta' }}"
                                                    title="Luluskan Peserta">
                                                    <i class="fa-solid fa-check me-1"></i> Luluskan
                                                </button>
                                            @endif
                                            <a href="{{ route('kursus.admin.peserta.wa', [$kegiatan->id, $p->id]) }}" target="_blank" class="btn btn-sm btn-success" title="Kirim Link Aktivasi via WhatsApp">
                                                <i class="fa-brands fa-whatsapp me-1"></i> Kirim WA
                                            </a>
                                            @if($p->has_real_email)
                                                <button type="button"
                                                    class="btn btn-sm btn-info text-white send-email-btn"
                                                    data-url="{{ route('kursus.admin.peserta.email', [$kegiatan->id, $p->id]) }}"
                                                    data-email="{{ $p->resolved_email }}"
                                                    data-name="{{ $p->user?->name ?? 'Peserta' }}"
                                                    title="Kirim Link Aktivasi via Email">
                                                    <i class="fa-solid fa-envelope me-1"></i> Kirim Email
                                                </button>
                                            @else
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-secondary"
                                                    disabled
                                                    title="Email masih placeholder / belum diisi. Klik ikon edit email terlebih dahulu.">
                                                    <i class="fa-solid fa-envelope me-1"></i> Kirim Email
                                                </button>
                                            @endif
                                            @if($aktivasiUrl)
                                                <button type="button" class="btn btn-sm btn-outline-secondary copy-link-btn" data-url="{{ $aktivasiUrl }}" title="Salin Link Aktivasi">
                                                    <i class="fa-regular fa-copy"></i>
                                                </button>
                                            @endif
                                            @if(auth()->user()?->hasRole('superadmin') || auth()->user()?->can('kursus.reset_user'))
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-danger reset-peserta-btn"
                                                    data-url="{{ route('kursus.admin.peserta.reset', [$kegiatan->id, $p->id]) }}"
                                                    data-name="{{ $p->user->name ?? 'Peserta' }}"
                                                    title="Reset Aktivasi & Verifikasi User">
                                                    <i class="fa-solid fa-rotate-left"></i>
                                                </button>
                                            @endif
                                        </div>
                                        @if($p->wa_sent_at || $p->email_sent_at)
                                            <div class="text-muted mt-1" style="font-size: 11px;">
                                                @if($p->wa_sent_at)
                                                    <span class="me-2">WA: {{ $p->wa_sent_at->format('d/m H:i') }}</span>
                                                @endif
                                                @if($p->email_sent_at)
                                                    <span>Email: {{ $p->email_sent_at->format('d/m H:i') }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada peserta di kegiatan ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($pesertas->hasPages())
                    <div class="card-footer bg-white">{{ $pesertas->links() }}</div>
                @endif
            </div>
        </form>
    </div>

    <div class="tab-pane fade" id="tabMateri">
        <div class="row g-3">
            <div class="col-md-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-semibold">Daftar Materi Kursus (Halaman 2 Sertifikat)</div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 50px;">No</th>
                                    <th>Materi Pelajaran</th>
                                    <th class="text-center" style="width: 100px;">Jam</th>
                                    <th class="text-end" style="width: 80px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($kegiatan->materis as $idx => $m)
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td>{{ $m->judul_materi }}</td>
                                        <td class="text-center">{{ $m->jam_pelajaran }}</td>
                                        <td class="text-end">
                                            <form method="POST" action="{{ route('kursus.admin.materi.destroy', [$kegiatan->id, $m->id]) }}" onsubmit="return confirm('Hapus materi ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td></td>
                                    <td class="text-end">Total Jam Pelajaran</td>
                                    <td class="text-center">{{ $kegiatan->total_jam }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-semibold">Tambah Materi</div>
                    <form method="POST" action="{{ route('kursus.admin.materi.store', $kegiatan->id) }}" class="card-body">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small">Judul Materi</label>
                            <input type="text" name="judul_materi" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Jumlah Jam</label>
                            <input type="number" name="jam_pelajaran" class="form-control form-control-sm" min="0" value="2" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Simpan Materi</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabPengajar">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold">Daftar Staf Pengajar (Tampil di Halaman 2 Sertifikat)</span>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahPengajar">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Staf Pengajar
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 50px;">No</th>
                            <th>Nama Pengajar</th>
                            <th>Peran</th>
                            <th>No. HP</th>
                            <th class="text-center">Tanda Tangan</th>
                            <th class="text-end" style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($kegiatan->narasumber ?? []) as $idx => $ns)
                            @php
                                $ttdUrl = !empty($ns['ttd_path']) ? app(\App\Services\BunnyCDNService::class)->getUrl($ns['ttd_path']) : '';
                            @endphp
                            <tr>
                                <td class="text-center">{{ $idx + 1 }}</td>
                                <td class="fw-semibold">{{ $ns['nama'] ?? '-' }}</td>
                                <td>{{ $ns['peran'] ?? 'Staf Pengajar' }}</td>
                                <td>{{ $ns['hp'] ?? '-' }}</td>
                                <td class="text-center">
                                    @if($ttdUrl)
                                        <img src="{{ $ttdUrl }}" style="height: 38px; max-width: 120px; object-fit: contain;" class="border rounded bg-white p-1">
                                    @else
                                        <span class="badge bg-light text-muted border">Belum upload TTD</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary btn-edit-pengajar"
                                            data-action="{{ route('kursus.admin.pengajar.update', [$kegiatan->id, $idx]) }}"
                                            data-nama="{{ $ns['nama'] ?? '' }}"
                                            data-peran="{{ $ns['peran'] ?? 'Staf Pengajar' }}"
                                            data-hp="{{ $ns['hp'] ?? '' }}"
                                            data-ttd="{{ $ttdUrl }}"
                                            title="Detail / Edit">
                                            <i class="fa-solid fa-pen-to-square"></i> Edit
                                        </button>
                                        <form method="POST" action="{{ route('kursus.admin.pengajar.destroy', [$kegiatan->id, $idx]) }}" onsubmit="return confirm('Hapus staf pengajar ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada staf pengajar pada kegiatan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Staf Pengajar -->
<div class="modal fade" id="modalTambahPengajar" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('kursus.admin.pengajar.store', $kegiatan->id) }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Staf Pengajar &amp; Upload TTD</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small">Nama Lengkap Pengajar *</label>
                    <input type="text" name="nama" class="form-control" placeholder="Contoh: Rudy Dwiprana" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small">Peran</label>
                        <input type="text" name="peran" class="form-control" value="Staf Pengajar">
                    </div>
                    <div class="col-6">
                        <label class="form-label small">No. HP</label>
                        <input type="text" name="hp" class="form-control" placeholder="0812...">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Upload Gambar TTD (PNG transparan disarankan)</label>
                    <input type="file" name="ttd_file" class="form-control" accept="image/png,image/jpeg,image/webp">
                    <div class="form-text">Otomatis diunggah ke BunnyCDN (<code>uploads/kursus/ttd</code>).</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-cloud-arrow-up me-1"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Detail / Edit Staf Pengajar -->
<div class="modal fade" id="modalEditPengajar" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="formEditPengajar" action="" enctype="multipart/form-data" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Detail &amp; Edit Staf Pengajar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small">Nama Lengkap Pengajar *</label>
                    <input type="text" name="nama" id="editPengajarNama" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small">Peran</label>
                        <input type="text" name="peran" id="editPengajarPeran" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label small">No. HP</label>
                        <input type="text" name="hp" id="editPengajarHp" class="form-control">
                    </div>
                </div>
                <div class="mb-3" id="editPengajarTtdPreviewWrap" style="display: none;">
                    <label class="form-label small d-block">TTD Saat Ini</label>
                    <img id="editPengajarTtdPreview" src="" style="max-height: 70px;" class="border rounded bg-white p-2">
                </div>
                <div class="mb-2">
                    <label class="form-label small">Ganti / Upload Gambar TTD Baru</label>
                    <input type="file" name="ttd_file" class="form-control" accept="image/png,image/jpeg,image/webp">
                    <div class="form-text">Kosongkan jika tidak ingin mengganti TTD. File diunggah ke BunnyCDN.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Import CSV -->
<div class="modal fade" id="modalImportCsv" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('kursus.admin.peserta.import_csv', $kegiatan->id) }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Import CSV Peserta</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="small text-muted">Unggah file CSV dengan kolom: <code>No, Nama, NIK, Daerah, Jenis kelamin, HP, Email</code>.</p>
                <input type="file" name="csv_file" class="form-control" accept=".csv,.txt" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Import Sekarang</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah dari Master Eksisting -->
<div class="modal fade" id="modalTambahEksisting" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('kursus.admin.peserta.store_existing', $kegiatan->id) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Pilih dari Master {{ $kegiatan->bidang_kursus === 'WASIT' ? 'Wasit' : 'Pelatih' }} Eksisting</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <input type="text" id="filterMasterInput" class="form-control form-control-sm" placeholder="Ketik nama, email, atau daerah untuk menyaring...">
                </div>
                <div class="border rounded" style="max-height: 340px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0 small" id="tableMasterPersonel">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th style="width: 34px;"></th>
                                <th>Nama</th>
                                <th>Level Saat Ini</th>
                                <th>Pengprov / Kontak</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($masterPersonel as $mp)
                                @php
                                    $lvl = $kegiatan->bidang_kursus === 'WASIT' ? ($mp->tingkat_wasit ?? '-') : ($mp->tingkat_pelatih ?? '-');
                                    $searchText = strtolower(($mp->user?->name ?? '') . ' ' . ($mp->user?->email ?? '') . ' ' . ($mp->pengprov?->nama_pengprov ?? ''));
                                @endphp
                                <tr data-search="{{ $searchText }}">
                                    <td><input type="checkbox" name="user_ids[]" value="{{ $mp->user_id }}" class="form-check-input"></td>
                                    <td>
                                        <div class="fw-semibold">{{ $mp->user?->name ?: '-' }}</div>
                                        <div class="text-muted">{{ $mp->user?->email }}</div>
                                    </td>
                                    <td><span class="badge bg-dark">{{ $lvl }}</span></td>
                                    <td>
                                        <div>{{ $mp->pengprov?->nama_pengprov ?: '-' }}</div>
                                        <div class="text-muted">{{ $mp->user?->phone ?: '-' }}</div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-3 text-muted">Semua data master sudah terdaftar pada kegiatan ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Tambahkan Terpilih</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Peserta -->
<div class="modal fade" id="modalTambahPeserta" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('kursus.admin.peserta.store', $kegiatan->id) }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Tambah Peserta Manual</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-12"><label class="form-label small">Nama Lengkap *</label><input type="text" name="nama" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label small">NIK</label><input type="text" name="nik" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label small">Jenis Kelamin</label><select name="jenis_kelamin" class="form-select form-select-sm"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
                <div class="col-md-6"><label class="form-label small">No. WhatsApp</label><input type="text" name="no_hp" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label small">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
                <div class="col-12"><label class="form-label small">Asal Daerah / Pengprov</label><input type="text" name="asal_daerah" class="form-control form-control-sm"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Peserta</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Terbitkan Sertifikat -->
<div class="modal fade" id="modalTerbitkanSertifikat" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('kursus.admin.generate_sertifikat', $kegiatan->id) }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Terbitkan Sertifikat Kursus (2 Halaman)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="small text-muted">Sertifikat akan diterbitkan untuk seluruh peserta berstatus <strong>LULUS</strong> dengan nomor otomatis mengikuti pola sertifikat PBVSI, serta memperbarui level pada master {{ $kegiatan->bidang_kursus === 'WASIT' ? 'Wasit' : 'Pelatih' }}.</p>
                <div class="mb-3">
                    <label class="form-label small">Template Sertifikat</label>
                    <select name="template_id" id="terbitTemplateSelect" class="form-select">
                        <option value="">-- Pilih Template Sertifikat --</option>
                        @foreach($templates as $tpl)
                            <option value="{{ $tpl->id }}" @selected((int) ($defaultTemplateId ?? $kegiatan->template_id) === (int) $tpl->id)>{{ $tpl->nama_template }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Tanggal Terbit Sertifikat *</label>
                    <input type="text" name="tanggal_terbit" id="terbitTanggalInput" class="form-control" value="{{ $defaultTanggalTerbit ?? date('Y-m-d') }}" placeholder="dd/mm/yyyy" autocomplete="off" required>
                    <div class="form-text">Format tampilan: <code>dd/mm/yyyy</code></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success">Terbitkan Sertifikat</button>
            </div>
        </form>
    </div>
</div>
<div class="modal fade" id="modalEditEmail" tabindex="-1">
    <div class="modal-dialog">
        <form id="formEditEmail" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-envelope-open-text text-primary me-2"></i>Edit Email Peserta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <div class="small text-muted">Nama Peserta</div>
                    <div class="fw-semibold" id="editEmailNama">-</div>
                </div>
                <div class="mb-3">
                    <div class="small text-muted">Email Saat Ini</div>
                    <div class="small text-break" id="editEmailCurrent">-</div>
                </div>
                <div class="mb-2">
                    <label for="editEmailInput" class="form-label small fw-semibold">Alamat Email Asli *</label>
                    <input type="email" name="email" id="editEmailInput" class="form-control" placeholder="contoh: nama@gmail.com" required>
                    <div class="form-text">Tidak boleh menggunakan domain placeholder <code>@pending.pbvsi.or.id</code>.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Email</button>
            </div>
        </form>
    </div>
</div>
@endsection

<form id="formResetPeserta" method="POST" class="d-none">
    @csrf
</form>

<form id="formUpdateKelulusan" method="POST" class="d-none">
    @csrf
    <input type="hidden" name="status_kelulusan" id="inputStatusKelulusan">
</form>

<form id="formSendEmail" method="POST" class="d-none">
    @csrf
</form>

<form id="formBulkKirimEmail" method="POST" class="d-none">
    @csrf
    <div id="bulkEmailIdsContainer"></div>
</form>

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalTerbit = document.getElementById('modalTerbitkanSertifikat');
        if (modalTerbit && window.jQuery && jQuery.fn.select2) {
            const $tplSelect = jQuery('#terbitTemplateSelect');
            $tplSelect.select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: '-- Pilih Template Sertifikat --',
                allowClear: true,
                dropdownParent: jQuery(modalTerbit),
            });
            modalTerbit.addEventListener('shown.bs.modal', function () {
                const defaultVal = @json($defaultTemplateId ?? $kegiatan->template_id);
                if (defaultVal) {
                    $tplSelect.val(String(defaultVal)).trigger('change');
                }
            });
        }
        if (window.flatpickr) {
            flatpickr('#terbitTanggalInput', {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                allowInput: true,
                defaultDate: @json($defaultTanggalTerbit ?? date('Y-m-d')),
            });
        }
    });
    document.querySelectorAll('.toggle-kelulusan-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const status = this.dataset.status;
            const name = this.dataset.name || 'peserta ini';
            const label = status === 'LULUS' ? 'LULUS' : 'TIDAK LULUS';
            if (confirm(`Ubah status kelulusan ${name} menjadi ${label}?`)) {
                const form = document.getElementById('formUpdateKelulusan');
                form.action = this.dataset.url;
                document.getElementById('inputStatusKelulusan').value = status;
                form.submit();
            }
        });
    });
    document.querySelectorAll('.reset-peserta-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const name = this.dataset.name || 'peserta ini';
            if (confirm(`Reset aktivasi & verifikasi untuk ${name}? User harus aktivasi ulang lewat tautan.`)) {
                const form = document.getElementById('formResetPeserta');
                form.action = this.dataset.url;
                form.submit();
            }
        });
    });
    document.getElementById('checkAllPeserta')?.addEventListener('change', function () {
        document.querySelectorAll('.peserta-check').forEach(cb => cb.checked = this.checked);
    });
    document.querySelectorAll('.copy-link-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            navigator.clipboard.writeText(this.dataset.url);
            this.innerHTML = '<i class="fa-solid fa-check text-success"></i>';
            setTimeout(() => { this.innerHTML = '<i class="fa-regular fa-copy"></i>'; }, 1500);
        });
    });
    document.getElementById('filterMasterInput')?.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        document.querySelectorAll('#tableMasterPersonel tbody tr[data-search]').forEach(tr => {
            tr.style.display = tr.dataset.search.includes(q) ? '' : 'none';
        });
    });
    document.querySelectorAll('.btn-edit-pengajar').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('formEditPengajar').action = this.dataset.action;
            document.getElementById('editPengajarNama').value = this.dataset.nama || '';
            document.getElementById('editPengajarPeran').value = this.dataset.peran || 'Staf Pengajar';
            document.getElementById('editPengajarHp').value = this.dataset.hp || '';
            const ttd = this.dataset.ttd || '';
            const wrap = document.getElementById('editPengajarTtdPreviewWrap');
            if (ttd) {
                document.getElementById('editPengajarTtdPreview').src = ttd;
                wrap.style.display = 'block';
            } else {
                wrap.style.display = 'none';
            }
            new bootstrap.Modal(document.getElementById('modalEditPengajar')).show();
        });
    });
    document.querySelectorAll('.btn-edit-email').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('formEditEmail').action = this.dataset.action;
            document.getElementById('editEmailNama').textContent = this.dataset.name || '-';
            const currentEmail = this.dataset.email || '-';
            document.getElementById('editEmailCurrent').textContent = currentEmail;
            const input = document.getElementById('editEmailInput');
            input.value = this.dataset.isPlaceholder === '1' ? '' : currentEmail;
            new bootstrap.Modal(document.getElementById('modalEditEmail')).show();
            setTimeout(() => input.focus(), 200);
        });
    });
    document.querySelectorAll('.send-email-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const name = this.dataset.name || 'peserta ini';
            const email = this.dataset.email || '';
            if (confirm(`Kirim link aktivasi ke email ${name} (${email})?`)) {
                const form = document.getElementById('formSendEmail');
                form.action = this.dataset.url;
                form.submit();
            }
        });
    });
    document.getElementById('btnBulkKirimEmail')?.addEventListener('click', function () {
        const checked = Array.from(document.querySelectorAll('.peserta-check:checked'));
        const msg = checked.length > 0
            ? `Kirim email link aktivasi ke ${checked.length} peserta terpilih? (Email placeholder akan dilewati otomatis)`
            : 'Tidak ada peserta yang dicentang. Kirim email link aktivasi ke SEMUA peserta yang memiliki email asli? (Email placeholder akan dilewati otomatis)';
        if (!confirm(msg)) {
            return;
        }
        const container = document.getElementById('bulkEmailIdsContainer');
        container.innerHTML = '';
        checked.forEach(cb => {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'peserta_ids[]';
            hidden.value = cb.value;
            container.appendChild(hidden);
        });
        const form = document.getElementById('formBulkKirimEmail');
        form.action = this.dataset.url;
        form.submit();
    });
</script>
@endpush
