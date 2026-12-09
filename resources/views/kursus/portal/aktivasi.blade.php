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
        .alert-standout-danger {
            background-color: #fef2f2;
            border: 1px solid #fca5a5;
            border-left: 5px solid #dc2626;
            color: #991b1b;
            border-radius: 8px;
            padding: 0.85rem 1rem;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.12);
        }
        .field-error-msg {
            color: #dc2626;
            font-size: 0.8125rem;
            font-weight: 600;
            margin-top: 0.35rem;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .form-control.is-invalid {
            border-color: #dc2626 !important;
            background-color: #fef2f2;
            box-shadow: 0 0 0 0.2rem rgba(220, 38, 38, 0.15);
        }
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
                <div class="alert-standout-danger small mb-4" role="alert">
                    <div class="fw-bold mb-1">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> Aktivasi Gagal, Periksa Data Berikut:
                    </div>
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

            <form id="aktivasiForm" method="POST" action="{{ route('sertifikasi.aktivasi.submit', $peserta->activation_token) }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Email Pribadi Aktif <span class="text-danger">*</span></label>
                    <input type="email" id="inputEmail" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $isPendingEmail ? '' : $currentEmail) }}" placeholder="nama@email.com" required>
                    <div class="form-text">Gunakan email pribadi Anda untuk login dan pemulihan akun.</div>
                    <div id="errorEmail" class="field-error-msg {{ $errors->has('email') ? '' : 'd-none' }}">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>@error('email'){{ $message }}@enderror</span>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nomor WhatsApp Aktif <span class="text-danger">*</span></label>
                    <input type="text" id="inputPhone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $peserta->user?->phone ?: $peserta->no_hp_import) }}" placeholder="0812xxxxxxxx" required>
                    <div id="errorPhone" class="field-error-msg {{ $errors->has('phone') ? '' : 'd-none' }}">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>@error('phone'){{ $message }}@enderror</span>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Buat Password Baru <span class="text-danger">*</span></label>
                    <input type="password" id="inputPassword" name="password" class="form-control @error('password') is-invalid @enderror" minlength="6" required>
                    <div id="errorPassword" class="field-error-msg {{ $errors->has('password') ? '' : 'd-none' }}">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>@error('password'){{ $message }}@enderror</span>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold small">Ulangi Password Baru <span class="text-danger">*</span></label>
                    <input type="password" id="inputPasswordConfirm" name="password_confirmation" class="form-control" minlength="6" required>
                    <div id="errorPasswordConfirm" class="field-error-msg d-none">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span></span>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="fa-solid fa-check-circle me-1"></i> Aktifkan Akun &amp; Lengkapi Data
                </button>
            </form>
        </div>
    </div>
    <script>
        (function () {
            const form = document.getElementById('aktivasiForm');
            const emailEl = document.getElementById('inputEmail');
            const phoneEl = document.getElementById('inputPhone');
            const passEl = document.getElementById('inputPassword');
            const confirmEl = document.getElementById('inputPasswordConfirm');

            function setError(input, errorBoxId, message) {
                const box = document.getElementById(errorBoxId);
                if (message) {
                    input.classList.add('is-invalid');
                    box.querySelector('span').textContent = message;
                    box.classList.remove('d-none');
                    return false;
                } else {
                    input.classList.remove('is-invalid');
                    box.querySelector('span').textContent = '';
                    box.classList.add('d-none');
                    return true;
                }
            }

            function validateEmail() {
                const val = emailEl.value.trim();
                if (!val) return setError(emailEl, 'errorEmail', 'Email pribadi aktif wajib diisi.');
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!re.test(val)) return setError(emailEl, 'errorEmail', 'Format email tidak valid (contoh: nama@email.com).');
                return setError(emailEl, 'errorEmail', '');
            }

            function validatePhone() {
                const val = phoneEl.value.trim();
                if (!val) return setError(phoneEl, 'errorPhone', 'Nomor WhatsApp aktif wajib diisi.');
                const re = /^(?:\+62|62|0)[0-9\s-]{8,20}$/;
                if (!re.test(val) || val.length > 25) {
                    return setError(phoneEl, 'errorPhone', 'Format nomor WhatsApp tidak valid (contoh: 081234567890 atau +6281234567890).');
                }
                return setError(phoneEl, 'errorPhone', '');
            }

            function validatePassword() {
                const val = passEl.value;
                if (!val) return setError(passEl, 'errorPassword', 'Password baru wajib diisi.');
                if (val.length < 6) return setError(passEl, 'errorPassword', 'Password minimal 6 karakter.');
                return setError(passEl, 'errorPassword', '');
            }

            function validateConfirm() {
                const val = confirmEl.value;
                if (!val) return setError(confirmEl, 'errorPasswordConfirm', 'Konfirmasi password wajib diisi.');
                if (val !== passEl.value) return setError(confirmEl, 'errorPasswordConfirm', 'Konfirmasi password tidak cocok.');
                return setError(confirmEl, 'errorPasswordConfirm', '');
            }

            emailEl.addEventListener('blur', validateEmail);
            emailEl.addEventListener('input', () => { if (emailEl.classList.contains('is-invalid')) validateEmail(); });
            phoneEl.addEventListener('blur', validatePhone);
            phoneEl.addEventListener('input', () => { if (phoneEl.classList.contains('is-invalid')) validatePhone(); });
            passEl.addEventListener('input', () => {
                if (passEl.classList.contains('is-invalid')) validatePassword();
                if (confirmEl.value.length > 0) validateConfirm();
            });
            confirmEl.addEventListener('input', validateConfirm);

            form.addEventListener('submit', function (e) {
                const okEmail = validateEmail();
                const okPhone = validatePhone();
                const okPass = validatePassword();
                const okConfirm = validateConfirm();

                if (!okEmail || !okPhone || !okPass || !okConfirm) {
                    e.preventDefault();
                    const firstInvalid = form.querySelector('.is-invalid');
                    if (firstInvalid) firstInvalid.focus();
                }
            });
        })();
    </script>
</body>
</html>
