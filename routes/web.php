<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KejurnasController;
use App\Http\Controllers\KejuaraanController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PersonelController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TeamPortalController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ProfileCompletionController;
use App\Http\Controllers\KycVerificationController;
use App\Http\Controllers\MenuManagerController;
use App\Http\Controllers\SertifikatAdminController;
use App\Http\Controllers\SertifikatPublikController;
use App\Http\Controllers\KursusAdminController;
use App\Http\Controllers\SertifikasiPortalController;

// Auth Routes (Login, Logout, & Lupa/Reset Password)
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('throttle:6,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/logout', [AuthController::class, 'logout'])->name('logout.get');

Route::get('/lupa-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/lupa-password', [AuthController::class, 'sendResetLinkEmail'])->name('password.email')->middleware('throttle:5,1');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update')->middleware('throttle:5,1');

// Verifikasi & Aktivasi Akun (Registrasi Anggota / Wasit)
Route::get('/verifikasi-akun', [AuthController::class, 'verifikasiAkun'])->name('verifikasi.akun');

// Pelengkapan Profil Wajib Pengguna (Auth)
Route::middleware(['auth'])->group(function () {
    Route::get('/lengkapi-profil', [ProfileCompletionController::class, 'showForm'])->name('profil.lengkapi');
    Route::post('/lengkapi-profil', [ProfileCompletionController::class, 'store'])->name('profil.lengkapi.store');
});

// Dashboard Utama Terproteksi Auth
Route::get('/', [DashboardController::class, 'index'])->name('dashboard.index')->middleware(['auth']);
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware(['auth']);

// Modul Portal Tim & Kontingen (Admin Tim)
Route::prefix('tim')->name('tim.')->middleware(['auth'])->group(function () {
    Route::get('/switch/{id}', [TeamPortalController::class, 'switchTeam'])->name('switch');
    Route::get('/profil', [TeamPortalController::class, 'profil'])->name('profil');
    Route::post('/profil', [TeamPortalController::class, 'updateProfil'])->name('profil.update');
    Route::get('/pemain', [TeamPortalController::class, 'pemain'])->name('pemain');
    Route::post('/pemain', [TeamPortalController::class, 'storePemain'])->name('pemain.store');
    Route::delete('/pemain/{id}', [TeamPortalController::class, 'destroyPemain'])->name('pemain.destroy');
    Route::get('/official', [TeamPortalController::class, 'official'])->name('official');
    Route::post('/official', [TeamPortalController::class, 'storeOfficial'])->name('official.store');
    Route::delete('/official/{id}', [TeamPortalController::class, 'destroyOfficial'])->name('official.destroy');
    Route::get('/roster', [TeamPortalController::class, 'roster'])->name('roster');
    Route::post('/roster', [TeamPortalController::class, 'updateRoster'])->name('roster.update');
    Route::get('/roster/print-o2', [TeamPortalController::class, 'printO2'])->name('roster.print_o2');
    Route::get('/akun', [TeamPortalController::class, 'akun'])->name('akun');
    Route::put('/akun', [TeamPortalController::class, 'updateAkun'])->name('akun.update');
});

// Halaman Publik Legalitas PBVSI (Kebijakan Privasi & Syarat Ketentuan)
Route::get('/kebijakan-privasi', function () {
    return view('legal.privacy');
})->name('legal.privacy');

Route::get('/syarat-ketentuan', function () {
    return view('legal.terms');
})->name('legal.terms');

// Modul Universal Kompetisi & Kejuaraan Nasional PBVSI
Route::prefix('kejuaraan')->name('kejuaraan.')->middleware(['auth'])->group(function () {
    Route::get('/{slug}', [KejuaraanController::class, 'show'])->name('index');
    Route::get('/{slug}/{tahun}', [KejuaraanController::class, 'show'])->name('tahun');

    // 1. CRUD Edisi Tahun Kejuaraan
    Route::post('/{slug}/edisi', [KejuaraanController::class, 'storeEdisi'])->name('edisi.store');
    Route::put('/{slug}/{tahun}/edisi', [KejuaraanController::class, 'updateEdisi'])->name('edisi.update');
    Route::delete('/{slug}/{tahun}/edisi', [KejuaraanController::class, 'destroyEdisi'])->name('edisi.destroy');

    // 2. Assign & Pengelolaan Kepesertaan Tim di Edisi (Bukan CRUD Master Tim)
    Route::get('/{slug}/{tahun}/tim/create', [KejuaraanController::class, 'createTeam'])->name('tim.create');
    Route::post('/{slug}/{tahun}/tim/assign', [KejuaraanController::class, 'assignTeam'])->name('tim.assign');
    Route::post('/{slug}/{tahun}/tim', [KejuaraanController::class, 'assignTeam'])->name('tim.store');
    Route::get('/{slug}/{tahun}/tim/{id}', [KejuaraanController::class, 'showTeam'])->name('tim.show');
    Route::get('/{slug}/{tahun}/tim/{id}/edit', [KejuaraanController::class, 'editTeam'])->name('tim.edit');
    Route::put('/{slug}/{tahun}/tim/{id}', [KejuaraanController::class, 'updateTeamParticipation'])->name('tim.update');
    Route::put('/{slug}/{tahun}/tim/{id}/atur-pul', [KejuaraanController::class, 'updateTeamParticipation'])->name('tim.atur_pul');
    Route::post('/{slug}/{tahun}/tim/{id}/toggle-active', [KejuaraanController::class, 'toggleActiveTeam'])->name('tim.toggle_active');
    Route::delete('/{slug}/{tahun}/tim/{id}', [KejuaraanController::class, 'destroyTeam'])->name('tim.destroy');
    Route::post('/{slug}/{tahun}/tim/{id}/restore', [KejuaraanController::class, 'restoreTeam'])->name('tim.restore');

    Route::get('/{slug}/{tahun}/tim', [KejuaraanController::class, 'teams'])->name('teams');
    Route::get('/{slug}/{tahun}/pemain', [KejuaraanController::class, 'players'])->name('players');
});

// Backward compatibility alias redirects
Route::middleware(['auth'])->group(function () {
    Route::get('/kejurnas/{kelompok_umur}/{tahun}', function ($kelompok_umur, $tahun) {
        $slug = 'kejurnas-' . strtolower($kelompok_umur);
        return redirect()->route('kejuaraan.tahun', ['slug' => $slug, 'tahun' => $tahun]);
    });
    Route::get('/kejurnas/{kelompok_umur}/{tahun}/tim', function ($kelompok_umur, $tahun) {
        $slug = 'kejurnas-' . strtolower($kelompok_umur);
        return redirect()->route('kejuaraan.teams', ['slug' => $slug, 'tahun' => $tahun]);
    });
    Route::get('/kejurnas/{kelompok_umur}/{tahun}/pemain', function ($kelompok_umur, $tahun) {
        $slug = 'kejurnas-' . strtolower($kelompok_umur);
        return redirect()->route('kejuaraan.players', ['slug' => $slug, 'tahun' => $tahun]);
    });
});

// Modul Profil Akun Saya (Semua Pengguna Terautentikasi)
Route::middleware(['auth'])->group(function () {
    Route::get('/profil-saya', [AuthController::class, 'profilSaya'])->name('akun.saya');
    Route::put('/profil-saya', [AuthController::class, 'updateProfilSaya'])->name('akun.saya.update');
});

// Modul Pengaturan & Master Data PBVSI Pusat (Superadmin atau User dengan permission master.data)
Route::prefix('master')->name('master.')->middleware(['auth', 'permission:master.data'])->group(function () {
    Route::get('/wilayah', [MasterController::class, 'wilayah'])->name('wilayah');
    Route::post('/wilayah/provinsi', [MasterController::class, 'storeProvinsi'])->name('wilayah.provinsi.store');
    Route::put('/wilayah/provinsi/{id}', [MasterController::class, 'updateProvinsi'])->name('wilayah.provinsi.update');
    Route::delete('/wilayah/provinsi/{id}', [MasterController::class, 'destroyProvinsi'])->name('wilayah.provinsi.destroy');
    
    Route::post('/wilayah/kabupaten', [MasterController::class, 'storeKabupaten'])->name('wilayah.kabupaten.store');
    Route::put('/wilayah/kabupaten/{id}', [MasterController::class, 'updateKabupaten'])->name('wilayah.kabupaten.update');
    Route::delete('/wilayah/kabupaten/{id}', [MasterController::class, 'destroyKabupaten'])->name('wilayah.kabupaten.destroy');

    // 2. Master Pengprov
    Route::get('/pengprov', [MasterController::class, 'pengprov'])->name('pengprov');
    Route::get('/pengprov/create', [MasterController::class, 'createPengprov'])->name('pengprov.create');
    Route::post('/pengprov', [MasterController::class, 'storePengprov'])->name('pengprov.store');
    Route::get('/pengprov/{id}/edit', [MasterController::class, 'editPengprov'])->name('pengprov.edit');
    Route::put('/pengprov/{id}', [MasterController::class, 'updatePengprov'])->name('pengprov.update');
    Route::delete('/pengprov/{id}', [MasterController::class, 'destroyPengprov'])->name('pengprov.destroy');

    // 3. Master Pengkot / Pengkab
    Route::get('/pengkot', [MasterController::class, 'pengkot'])->name('pengkot');
    Route::get('/pengkot/create', [MasterController::class, 'createPengkot'])->name('pengkot.create');
    Route::post('/pengkot', [MasterController::class, 'storePengkot'])->name('pengkot.store');
    Route::get('/pengkot/{id}/edit', [MasterController::class, 'editPengkot'])->name('pengkot.edit');
    Route::put('/pengkot/{id}', [MasterController::class, 'updatePengkot'])->name('pengkot.update');
    Route::delete('/pengkot/{id}', [MasterController::class, 'destroyPengkot'])->name('pengkot.destroy');
    Route::get('/api/kabupaten-by-pengprov/{pengprovId}', [MasterController::class, 'apiKabupatenByPengprov'])->name('api.kabupaten_by_pengprov');
    Route::get('/api/pengkot-by-pengprov/{pengprovId}', [MasterController::class, 'apiPengkotByPengprov'])->name('api.pengkot_by_pengprov');

    // 4. Master Klub / Tim
    Route::get('/klub', [MasterController::class, 'klub'])->name('klub');
    Route::get('/klub/create', [MasterController::class, 'createKlub'])->name('klub.create');
    Route::get('/klub/{id}/edit', [MasterController::class, 'editKlub'])->name('klub.edit');
    Route::get('/klub/{tipe}/{id}', [MasterController::class, 'detailTim'])->whereIn('tipe', ['klub', 'pengprov'])->name('klub.detail');
    Route::get('/klub/{id}', function ($id) {
        $token = is_numeric($id) ? \App\Services\SecureId::encrypt($id, 'klub') : $id;
        return redirect()->route('master.klub.detail', ['tipe' => 'klub', 'id' => $token]);
    });
    Route::post('/klub', [MasterController::class, 'storeKlub'])->name('klub.store');
    Route::put('/klub/{id}', [MasterController::class, 'updateKlub'])->name('klub.update');
    Route::delete('/klub/{id}', [MasterController::class, 'destroyKlub'])->name('klub.destroy');

    // 5. Master Jabatan
    Route::get('/jabatan', [MasterController::class, 'jabatan'])->name('jabatan');
    Route::get('/jabatan/create', [MasterController::class, 'createJabatan'])->name('jabatan.create');
    Route::post('/jabatan', [MasterController::class, 'storeJabatan'])->name('jabatan.store');
    Route::get('/jabatan/{id}/edit', [MasterController::class, 'editJabatan'])->name('jabatan.edit');
    Route::put('/jabatan/{id}', [MasterController::class, 'updateJabatan'])->name('jabatan.update');
    Route::delete('/jabatan/{id}', [MasterController::class, 'destroyJabatan'])->name('jabatan.destroy');

    // 6. Master Posisi Pemain
    Route::get('/posisi', [MasterController::class, 'posisi'])->name('posisi');
    Route::get('/posisi/create', [MasterController::class, 'createPosisi'])->name('posisi.create');
    Route::post('/posisi', [MasterController::class, 'storePosisi'])->name('posisi.store');
    Route::get('/posisi/{id}/edit', [MasterController::class, 'editPosisi'])->name('posisi.edit');
    Route::put('/posisi/{id}', [MasterController::class, 'updatePosisi'])->name('posisi.update');
    Route::delete('/posisi/{id}', [MasterController::class, 'destroyPosisi'])->name('posisi.destroy');
});

// Modul Manajemen User & RBAC (Superadmin atau User dengan permission user.manage)
Route::prefix('master')->name('master.')->middleware(['auth', 'permission:user.manage'])->group(function () {
    // 7. Master User & RBAC
    Route::get('/admin-tim', [MasterController::class, 'adminTim'])->name('admin_tim');
    Route::get('/users', [MasterController::class, 'users'])->name('users');
    Route::get('/users/create', [MasterController::class, 'createUser'])->name('users.create');
    Route::post('/users', [MasterController::class, 'storeUser'])->name('users.store');
    Route::get('/users/{id}/edit', [MasterController::class, 'editUser'])->name('users.edit');
    Route::get('/users/{id}/raw-password', [MasterController::class, 'getRawPassword'])->name('users.raw_password');
    Route::put('/users/{id}', [MasterController::class, 'updateUser'])->name('users.update');
    Route::delete('/users/{id}', [MasterController::class, 'destroyUser'])->name('users.destroy');
    Route::post('/permissions', [MasterController::class, 'storePermission'])->name('permissions.store');
});

// Modul Verifikasi KYC & Manajemen Menu Dinamis (Bisa diakses Superadmin atau User dengan Permission Khusus)
Route::prefix('master')->name('master.')->middleware(['auth'])->group(function () {
    // Verifikasi KYC & KTP Pengguna
    Route::get('/kyc', [KycVerificationController::class, 'index'])->name('kyc.index');
    Route::get('/kyc/{id}', [KycVerificationController::class, 'show'])->name('kyc.show');
    Route::post('/kyc/{id}/approve', [KycVerificationController::class, 'approve'])->name('kyc.approve');
    Route::post('/kyc/{id}/reject', [KycVerificationController::class, 'reject'])->name('kyc.reject');

    // Manajemen Menu & Submenu Navigasi
    Route::get('/menus', [MenuManagerController::class, 'index'])->name('menus.index');
    Route::post('/menus', [MenuManagerController::class, 'store'])->name('menus.store');
    Route::get('/menus/{id}', [MenuManagerController::class, 'show'])->name('menus.show');
    Route::put('/menus/{id}', [MenuManagerController::class, 'update'])->name('menus.update');
    Route::delete('/menus/{id}', [MenuManagerController::class, 'destroy'])->name('menus.destroy');
    Route::post('/menus/{id}/toggle', [MenuManagerController::class, 'toggle'])->name('menus.toggle');
});

// Modul Database Personel & Anggota PBVSI Pusat (Superadmin atau User dengan permission personel.manage)
Route::prefix('personel')->name('personel.')->middleware(['auth', 'permission:personel.manage'])->group(function () {
    // 1. Bank Pemain
    Route::get('/pemain', [PersonelController::class, 'pemain'])->name('pemain');
    Route::get('/pemain/create', [PersonelController::class, 'createPemain'])->name('pemain.create');
    Route::post('/pemain', [PersonelController::class, 'storePemain'])->name('pemain.store');
    Route::get('/pemain/{id}/edit', [PersonelController::class, 'editPemain'])->name('pemain.edit');
    Route::put('/pemain/{id}', [PersonelController::class, 'updatePemain'])->name('pemain.update');
    Route::delete('/pemain/{id}', [PersonelController::class, 'destroyPemain'])->name('pemain.destroy');
    Route::post('/pemain/{id}/verifikasi', [PersonelController::class, 'verifikasiPemain'])->name('pemain.verifikasi');

    // 2. Data Pelatih
    Route::get('/pelatih', [PersonelController::class, 'pelatih'])->name('pelatih');
    Route::get('/pelatih/create', [PersonelController::class, 'createPelatih'])->name('pelatih.create');
    Route::post('/pelatih', [PersonelController::class, 'storePelatih'])->name('pelatih.store');
    Route::get('/pelatih/{id}/edit', [PersonelController::class, 'editPelatih'])->name('pelatih.edit');
    Route::put('/pelatih/{id}', [PersonelController::class, 'updatePelatih'])->name('pelatih.update');
    Route::delete('/pelatih/{id}', [PersonelController::class, 'destroyPelatih'])->name('pelatih.destroy');

    // 3. Data Wasit
    Route::get('/wasit', [PersonelController::class, 'wasit'])->name('wasit');
    Route::get('/wasit/create', [PersonelController::class, 'createWasit'])->name('wasit.create');
    Route::post('/wasit', [PersonelController::class, 'storeWasit'])->name('wasit.store');
    Route::get('/wasit/{id}/edit', [PersonelController::class, 'editWasit'])->name('wasit.edit');
    Route::put('/wasit/{id}', [PersonelController::class, 'updateWasit'])->name('wasit.update');
    Route::delete('/wasit/{id}', [PersonelController::class, 'destroyWasit'])->name('wasit.destroy');

    // 4. Data Official
    Route::get('/official', [PersonelController::class, 'official'])->name('official');
    Route::get('/official/create', [PersonelController::class, 'createOfficial'])->name('official.create');
    Route::post('/official', [PersonelController::class, 'storeOfficial'])->name('official.store');
    Route::get('/official/{id}/edit', [PersonelController::class, 'editOfficial'])->name('official.edit');
    Route::put('/official/{id}', [PersonelController::class, 'updateOfficial'])->name('official.update');
    Route::delete('/official/{id}', [PersonelController::class, 'destroyOfficial'])->name('official.destroy');
});

// Modul Audit Log & Keamanan Platform (Superadmin atau User dengan permission audit.view)
Route::prefix('audit-logs')->name('audit-logs.')->middleware(['auth', 'permission:audit.view'])->group(function () {
    Route::get('/', [AuditLogController::class, 'index'])->name('index');
    Route::get('/{id}', [AuditLogController::class, 'show'])->name('show');
});

// Shortcut alias redirects
Route::redirect('/pemain', '/personel/pemain');
Route::redirect('/pelatih', '/personel/pelatih');
Route::redirect('/wasit', '/personel/wasit');
Route::redirect('/official', '/personel/official');

// =========================================================================
// MODUL SERTIFIKAT PBVSI (ADMIN, DIREKTORI PUBLIK, VALIDASI QR, & API WP)
// =========================================================================
Route::prefix('admin/sertifikat')->name('sertifikat.admin.')->middleware(['auth', 'permission:sertifikat.manage'])->group(function () {
    Route::get('/', [SertifikatAdminController::class, 'index'])->name('index');
    Route::get('/generate', [SertifikatAdminController::class, 'create'])->name('generate');
    Route::post('/generate', [SertifikatAdminController::class, 'storeGenerate'])->name('generate.store');
    Route::post('/bulk-template', [SertifikatAdminController::class, 'bulkUpdateTemplate'])->name('bulk_template');
    Route::post('/bulk-team-status', [SertifikatAdminController::class, 'bulkTeamStatus'])->name('bulk_team_status');
    Route::put('/{id}', [SertifikatAdminController::class, 'update'])->name('update');
    Route::post('/{id}/toggle', [SertifikatAdminController::class, 'toggleStatus'])->name('toggle');
    Route::delete('/{id}', [SertifikatAdminController::class, 'destroy'])->name('destroy');
    Route::get('/{id}/pdf', [SertifikatAdminController::class, 'previewPdf'])->name('pdf');

    Route::get('/templates/list', [SertifikatAdminController::class, 'templates'])->name('templates');
    Route::post('/templates', [SertifikatAdminController::class, 'storeTemplate'])->name('templates.store');
    Route::put('/templates/{id}', [SertifikatAdminController::class, 'updateTemplate'])->name('templates.update');
    Route::get('/templates/{id}/editor', [SertifikatAdminController::class, 'editor'])->name('templates.editor');
    Route::post('/templates/{id}/editor', [SertifikatAdminController::class, 'saveLayout'])->name('templates.save_layout');
    Route::post('/templates/{id}/duplicate', [SertifikatAdminController::class, 'duplicateTemplate'])->name('templates.duplicate');
    Route::get('/templates/{id}/preview-pdf', [SertifikatAdminController::class, 'previewTemplatePdf'])->name('templates.preview_pdf');
    Route::post('/templates/upload-asset', [SertifikatAdminController::class, 'uploadAsset'])->name('templates.upload_asset');
    Route::post('/edisi/{edisiId}/toggle-publik', [SertifikatAdminController::class, 'toggleEdisiPublik'])->name('edisi.toggle');
});

// Halaman Publik & Validasi QR (Kompatibel dengan URL sertifikat.pbvsi.or.id)
Route::redirect('/public/sertifikat', '/sertifikat');
Route::get('/sertifikat', [SertifikatPublikController::class, 'index'])->name('sertifikat.publik.index');
Route::get('/sertifikat/kursus/{id}', [SertifikatPublikController::class, 'showKursus'])->name('sertifikat.publik.kursus.show');
Route::get('/sertifikat/download/{token}', [SertifikatPublikController::class, 'download'])->name('sertifikat.publik.download');
Route::get('/sertifikat/{slug}', [SertifikatPublikController::class, 'show'])->name('sertifikat.publik.show');

Route::get('/validasi', [SertifikatPublikController::class, 'validasi'])->name('sertifikat.validasi');
Route::get('/validasi/{uuid}', [SertifikatPublikController::class, 'validasi'])->name('sertifikat.validasi.uuid');

// REST API Publik untuk integrasi WordPress pbvsi.or.id
Route::prefix('api/public/sertifikat')->group(function () {
    Route::get('/edisi', [SertifikatPublikController::class, 'apiEdisi']);
    Route::get('/edisi/{slug}', [SertifikatPublikController::class, 'apiSertifikat']);
    Route::get('/kursus', [SertifikatPublikController::class, 'apiKursus']);
    Route::get('/kursus/{id}', [SertifikatPublikController::class, 'apiKursusSertifikat']);
    Route::get('/cek', [SertifikatPublikController::class, 'apiCek']);
});

// =========================================================================
// MODUL SERTIFIKASI WASIT & PELATIH (KURSUS, AKTIVASI WA, & PORTAL)
// =========================================================================
Route::get('/aktivasi-sertifikasi/{token}', [SertifikasiPortalController::class, 'showAktivasi'])->name('sertifikasi.aktivasi');
Route::post('/aktivasi-sertifikasi/{token}', [SertifikasiPortalController::class, 'submitAktivasi'])->name('sertifikasi.aktivasi.submit');

Route::middleware(['auth'])->group(function () {
    Route::get('/sertifikasi-saya', [SertifikasiPortalController::class, 'index'])->name('sertifikasi.portal');
    Route::get('/sertifikasi-saya/download/{sertifikatId}', [SertifikasiPortalController::class, 'download'])->name('sertifikasi.portal.download');
});

Route::prefix('admin/kursus')->name('kursus.admin.')->middleware(['auth', 'permission:kursus.manage'])->group(function () {
    Route::get('/', [KursusAdminController::class, 'index'])->name('index');
    Route::post('/', [KursusAdminController::class, 'store'])->name('store');

    Route::get('/peserta', [KursusAdminController::class, 'pesertaIndex'])->name('peserta.index');
    Route::get('/peserta/{pesertaId}/detail', [KursusAdminController::class, 'pesertaDetail'])->name('peserta.detail');
    Route::get('/sertifikat', [KursusAdminController::class, 'sertifikatIndex'])->name('sertifikat.index');

    Route::get('/{id}', [KursusAdminController::class, 'show'])->name('show');
    Route::put('/{id}', [KursusAdminController::class, 'update'])->name('update');
    Route::delete('/{id}', [KursusAdminController::class, 'destroy'])->name('destroy');

    Route::post('/{id}/materi', [KursusAdminController::class, 'storeMateri'])->name('materi.store');
    Route::delete('/{id}/materi/{materiId}', [KursusAdminController::class, 'destroyMateri'])->name('materi.destroy');

    Route::post('/{id}/pengajar', [KursusAdminController::class, 'storePengajar'])->name('pengajar.store');
    Route::put('/{id}/pengajar/{index}', [KursusAdminController::class, 'updatePengajar'])->name('pengajar.update');
    Route::delete('/{id}/pengajar/{index}', [KursusAdminController::class, 'destroyPengajar'])->name('pengajar.destroy');

    Route::post('/{id}/peserta', [KursusAdminController::class, 'storePeserta'])->name('peserta.store');
    Route::post('/{id}/peserta-eksisting', [KursusAdminController::class, 'storePesertaExisting'])->name('peserta.store_existing');
    Route::post('/{id}/import-csv', [KursusAdminController::class, 'importCsv'])->name('peserta.import_csv');
    Route::post('/{id}/peserta/{pesertaId}/kelulusan', [KursusAdminController::class, 'updateKelulusan'])->name('peserta.kelulusan');
    Route::post('/{id}/peserta/bulk-kelulusan', [KursusAdminController::class, 'bulkKelulusan'])->name('peserta.bulk_kelulusan');
    Route::post('/{id}/peserta/bulk-email', [KursusAdminController::class, 'bulkSendEmail'])->name('peserta.bulk_email');
    Route::get('/{id}/peserta/{pesertaId}/wa', [KursusAdminController::class, 'sendWaLink'])->name('peserta.wa');
    Route::post('/{id}/peserta/{pesertaId}/email', [KursusAdminController::class, 'updatePesertaEmail'])->name('peserta.update_email');
    Route::post('/{id}/peserta/{pesertaId}/send-email', [KursusAdminController::class, 'sendEmailLink'])->name('peserta.email');
    Route::post('/{id}/peserta/{pesertaId}/reset', [KursusAdminController::class, 'resetPeserta'])->name('peserta.reset');
    Route::get('/{id}/peserta/{pesertaId}/preview-pdf', [KursusAdminController::class, 'previewPesertaPdf'])->name('peserta.preview_pdf');
    Route::post('/{id}/generate-sertifikat', [KursusAdminController::class, 'generateCertificates'])->name('generate_sertifikat');
});
