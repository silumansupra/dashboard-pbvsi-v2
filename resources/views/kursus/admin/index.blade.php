@extends('layouts.app')

@section('title', 'Sertifikasi Wasit & Pelatih PBVSI')

@section('content')
<div class="breadcrumb-custom">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Sertifikasi Wasit & Pelatih</li>
        </ol>
    </nav>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="fw-bold mb-1">Modul Sertifikasi Wasit & Pelatih</h3>
        <p class="text-muted mb-0 small">Kelola kegiatan kursus, peserta, aktivasi akun via WhatsApp, kelulusan, dan penerbitan sertifikat 2 halaman (terpisah dari sertifikat kejuaraan).</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahKegiatan">
        <i class="fa-solid fa-plus me-1"></i> Tambah Kegiatan Kursus
    </button>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Kegiatan Kursus</div>
                <div class="fs-3 fw-bold">{{ $stats['total_kegiatan'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Peserta Terdaftar</div>
                <div class="fs-3 fw-bold text-primary">{{ $stats['total_peserta'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Belum Aktivasi Akun</div>
                <div class="fs-3 fw-bold text-warning">{{ $stats['belum_klaim'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Peserta Dinyatakan Lulus</div>
                <div class="fs-3 fw-bold text-success">{{ $stats['lulus'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Bidang</label>
                <select name="bidang" class="form-select form-select-sm">
                    <option value="">Semua Bidang</option>
                    <option value="WASIT" @selected(request('bidang') === 'WASIT')>Wasit</option>
                    <option value="PELATIH" @selected(request('bidang') === 'PELATIH')>Pelatih</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Tingkatan Level</label>
                <select name="level" class="form-select form-select-sm">
                    <option value="">Semua Level</option>
                    @foreach(array_unique(array_merge($wasitLevels, $pelatihLevels)) as $lvl)
                        <option value="{{ $lvl }}" @selected(request('level') === $lvl)>{{ $lvl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">Cari Kegiatan / Lokasi</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Nama kegiatan, kota, lokasi...">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="fa-solid fa-magnifying-glass me-1"></i> Filter</button>
                <a href="{{ route('kursus.admin.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kegiatan Kursus</th>
                    <th>Bidang & Kategori</th>
                    <th>Level</th>
                    <th>Tanggal & Lokasi</th>
                    <th class="text-center">Materi</th>
                    <th class="text-center">Peserta</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($kegiatans as $k)
                    <tr>
                        <td>
                            <a href="{{ route('kursus.admin.show', $k->id) }}" class="fw-semibold text-decoration-none">{{ $k->nama_kegiatan }}</a>
                            <div class="small text-muted">{{ $k->pengprov?->nama_pengprov ?: 'PP. PBVSI' }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $k->bidang_kursus === 'WASIT' ? 'bg-info text-dark' : 'bg-primary' }}">{{ $k->bidang_kursus }}</span>
                            <div class="small text-muted mt-1">{{ $k->kategori_label }}</div>
                        </td>
                        <td><span class="badge bg-dark">{{ $k->level_tingkat }}</span></td>
                        <td>
                            <div>{{ $k->tanggal_label ?: ($k->tanggal_mulai?->format('d M Y') . ' - ' . $k->tanggal_selesai?->format('d M Y')) }}</div>
                            <div class="small text-muted">{{ $k->lokasi_kursus ?: '-' }}</div>
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark border">{{ $k->materis_count }}</span></td>
                        <td class="text-center"><span class="badge bg-light text-dark border">{{ $k->pesertas_count }}</span></td>
                        <td>
                            <span class="badge {{ $k->status_kegiatan === 'SELESAI' ? 'bg-success' : ($k->status_kegiatan === 'BERJALAN' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                {{ $k->status_kegiatan }}
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('kursus.admin.show', $k->id) }}" class="btn btn-sm btn-outline-primary" title="Kelola Peserta & Materi">
                                    <i class="fa-solid fa-folder-open me-1"></i> Kelola
                                </a>
                                <button type="button"
                                    class="btn btn-sm btn-outline-secondary btn-edit-kegiatan"
                                    data-action="{{ route('kursus.admin.update', $k->id) }}"
                                    data-nama="{{ $k->nama_kegiatan }}"
                                    data-bidang="{{ $k->bidang_kursus }}"
                                    data-kategori="{{ $k->kategori_bidang }}"
                                    data-level="{{ $k->level_tingkat }}"
                                    data-pengprov="{{ $k->pengprov_id }}"
                                    data-status="{{ $k->status_kegiatan }}"
                                    data-lokasi="{{ $k->lokasi_kursus }}"
                                    data-zona="{{ $k->zona_daerah }}"
                                    data-mulai="{{ $k->tanggal_mulai?->format('Y-m-d') }}"
                                    data-selesai="{{ $k->tanggal_selesai?->format('Y-m-d') }}"
                                    data-tanggallabel="{{ $k->tanggal_label }}"
                                    title="Edit Kegiatan">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form method="POST" action="{{ route('kursus.admin.destroy', $k->id) }}" onsubmit="return confirm('Hapus kegiatan kursus ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">Belum ada data kegiatan kursus.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($kegiatans->hasPages())
        <div class="card-footer bg-white">{{ $kegiatans->links() }}</div>
    @endif
</div>

<!-- Modal Tambah Kegiatan -->
<div class="modal fade" id="modalTambahKegiatan" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('kursus.admin.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Kegiatan Kursus Wasit / Pelatih</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Nama Kegiatan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_kegiatan" class="form-control" required placeholder="Contoh: Kursus Wasit Bolavoli Tingkat Nasional - Jakarta 2026">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Bidang <span class="text-danger">*</span></label>
                        <select name="bidang_kursus" id="bidangSelect" class="form-select" required>
                            <option value="WASIT">Wasit</option>
                            <option value="PELATIH">Pelatih</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Kategori <span class="text-danger">*</span></label>
                        <select name="kategori_bidang" class="form-select" required>
                            <option value="INDOOR">Bolavoli Indoor</option>
                            <option value="VOLI_PANTAI">Bolavoli Pantai</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Level / Tingkatan <span class="text-danger">*</span></label>
                        <select name="level_tingkat" id="levelSelect" class="form-select" required></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Pengprov Tuan Rumah</label>
                        <select name="pengprov_id" class="form-select">
                            <option value="">-- PP. PBVSI Pusat --</option>
                            @foreach($pengprovs as $p)
                                <option value="{{ $p->id }}">{{ $p->nama_pengprov }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status Kegiatan</label>
                        <select name="status_kegiatan" class="form-select">
                            <option value="TERJADWAL">TERJADWAL</option>
                            <option value="BERJALAN">BERJALAN</option>
                            <option value="SELESAI">SELESAI</option>
                            <option value="BATAL">BATAL</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Lokasi Kursus</label>
                        <input type="text" name="lokasi_kursus" class="form-control" placeholder="Hotel / Gedung / Kota">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Zona Daerah</label>
                        <input type="text" name="zona_daerah" class="form-control" placeholder="JAWA / SUMATERA / TIMUR">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Label Tanggal Teks</label>
                        <input type="text" name="tanggal_label" class="form-control" placeholder="13 - 20 September 2026">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Staf Pengajar / Narasumber (1 baris = Nama | Peran | HP)</label>
                        <textarea name="narasumber_text" rows="2" class="form-control" placeholder="Rudy Dwiprana | Staf Pengajar | 081252711558&#10;I Made Sudiasa Adnyana | Staf Pengajar | 08123940441"></textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="isi_materi_default" value="1" id="isiMateriDefault" checked>
                            <label class="form-check-label" for="isiMateriDefault">Otomatis isi daftar materi & jam pelajaran standar PP. PBVSI</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Kegiatan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kegiatan -->
<div class="modal fade" id="modalEditKegiatan" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" id="formEditKegiatan" action="" class="modal-content">
            @csrf
            @method('PUT')
            <input type="hidden" name="redirect_to" value="index">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Kegiatan Kursus Wasit / Pelatih</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Nama Kegiatan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_kegiatan" id="editNama" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Bidang <span class="text-danger">*</span></label>
                        <select name="bidang_kursus" id="editBidang" class="form-select" required>
                            <option value="WASIT">Wasit</option>
                            <option value="PELATIH">Pelatih</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Kategori <span class="text-danger">*</span></label>
                        <select name="kategori_bidang" id="editKategori" class="form-select" required>
                            <option value="INDOOR">Bolavoli Indoor</option>
                            <option value="VOLI_PANTAI">Bolavoli Pantai</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Level / Tingkatan <span class="text-danger">*</span></label>
                        <select name="level_tingkat" id="editLevel" class="form-select" required></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Pengprov Tuan Rumah</label>
                        <select name="pengprov_id" id="editPengprov" class="form-select">
                            <option value="">-- PP. PBVSI Pusat --</option>
                            @foreach($pengprovs as $p)
                                <option value="{{ $p->id }}">{{ $p->nama_pengprov }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status Kegiatan</label>
                        <select name="status_kegiatan" id="editStatus" class="form-select">
                            <option value="TERJADWAL">TERJADWAL</option>
                            <option value="BERJALAN">BERJALAN</option>
                            <option value="SELESAI">SELESAI</option>
                            <option value="BATAL">BATAL</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Lokasi Kursus</label>
                        <input type="text" name="lokasi_kursus" id="editLokasi" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Zona Daerah</label>
                        <input type="text" name="zona_daerah" id="editZona" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" id="editMulai" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" id="editSelesai" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Label Tanggal Teks</label>
                        <input type="text" name="tanggal_label" id="editTanggalLabel" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const wasitLevels = @json($wasitLevels);
    const pelatihLevels = @json($pelatihLevels);
    const bidangEl = document.getElementById('bidangSelect');
    const levelEl = document.getElementById('levelSelect');

    function syncLevels(targetBidangEl, targetLevelEl, selectedValue = null) {
        const list = targetBidangEl.value === 'WASIT' ? wasitLevels : pelatihLevels;
        targetLevelEl.innerHTML = '';
        list.forEach(lvl => {
            const opt = document.createElement('option');
            opt.value = lvl;
            opt.textContent = lvl;
            if (selectedValue && selectedValue === lvl) opt.selected = true;
            targetLevelEl.appendChild(opt);
        });
    }
    bidangEl.addEventListener('change', () => syncLevels(bidangEl, levelEl));
    syncLevels(bidangEl, levelEl);

    const editBidangEl = document.getElementById('editBidang');
    const editLevelEl = document.getElementById('editLevel');
    editBidangEl.addEventListener('change', () => syncLevels(editBidangEl, editLevelEl));

    document.querySelectorAll('.btn-edit-kegiatan').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('formEditKegiatan').action = this.dataset.action;
            document.getElementById('editNama').value = this.dataset.nama || '';
            editBidangEl.value = this.dataset.bidang || 'WASIT';
            syncLevels(editBidangEl, editLevelEl, this.dataset.level || '');
            document.getElementById('editKategori').value = this.dataset.kategori || 'INDOOR';
            document.getElementById('editPengprov').value = this.dataset.pengprov || '';
            document.getElementById('editStatus').value = this.dataset.status || 'TERJADWAL';
            document.getElementById('editLokasi').value = this.dataset.lokasi || '';
            document.getElementById('editZona').value = this.dataset.zona || '';
            document.getElementById('editMulai').value = this.dataset.mulai || '';
            document.getElementById('editSelesai').value = this.dataset.selesai || '';
            document.getElementById('editTanggalLabel').value = this.dataset.tanggallabel || '';
            new bootstrap.Modal(document.getElementById('modalEditKegiatan')).show();
        });
    });
</script>
@endpush
