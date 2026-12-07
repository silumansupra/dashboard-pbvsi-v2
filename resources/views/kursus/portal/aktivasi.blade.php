<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aktivasi Akun Sertifikasi &bull; PP. PBVSI</title>
    <link href="{{ asset('assets/adminkit/css/app.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background: #f1f5f9; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem 1rem; }
        .aktivasi-card { max-width: 520px; width: 100%; border-radius: 14px; border: 0; box-shadow: 0 12px 32px rgba(15, 23, 42, .08); }
    </style>
</head>
<body>
    <div class="card aktivasi-card">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('assets/images/logo_pbvsi.png') }}" alt="PBVSI" style="height: 54px;" class="mb-2">
                <h4 class="fw-bold mb-1">Aktivasi Akun Sertifikasi PBVSI</h4>
                <p class="text-muted small mb-0">{{ $peserta->kegiatan?->nama_kegiatan }}</p>
            </div>

            <div class="bg-light rounded p-3 mb-4 small">
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Nama Peserta</span>
                    <strong>{{ $peserta->user?->name }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Bidang / Level</span>
                    <strong>{{ $peserta->kegiatan?->bidang_kursus }} &bull; {{ $peserta->kegiatan?->level_tingkat }}</strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Asal Daerah</span>
                    <strong>{{ $peserta->asal_daerah ?: '-' }}</strong>
                </div>
            </div>

            @if($errors->any())
                <div class="alert alert-danger small">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $currentEmail = $peserta->user?->email ?? '';
                $isPendingEmail = str_ends_with($currentEmail, '@pending.pbvsi.or.id');
            @endphp

            <form method="POST" action="{{ route('sertifikasi.aktivasi.submit', $peserta->activation_token) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Email Pribadi Aktif <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $isPendingEmail ? '' : $currentEmail) }}" placeholder="nama@email.com" required>
                    <div class="form-text">Gunakan email pribadi Anda untuk login dan pemulihan akun.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nomor WhatsApp Aktif <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $peserta->user?->phone ?: $peserta->no_hp_import) }}" placeholder="0812xxxxxxxx" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Buat Password Baru <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold small">Ulangi Password Baru <span class="text-danger">*</span></label>
                    <input type="password" name="password_confirmation" class="form-control" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="fa-solid fa-check-circle me-1"></i> Aktifkan Akun &amp; Lengkapi Data
                </button>
            </form>
        </div>
    </div>
</body>
</html>
