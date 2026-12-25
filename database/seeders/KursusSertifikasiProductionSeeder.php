<?php

namespace Database\Seeders;

use App\Models\KursusKegiatan;
use App\Models\KursusMateri;
use App\Models\KursusPeserta;
use App\Models\Menu;
use App\Models\Pelatih;
use App\Models\Pengprov;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SertifikatTemplate;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\MenuService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeder aman untuk deployment production (idempotent & non-destructive).
 * - Membuat/memastikan template sertifikat 2 halaman Wasit & Pelatih.
 * - Mendaftarkan menu dinamis & permission portal Wasit/Pelatih.
 * - Mengimpor 9 kegiatan kursus 2026, materi standar, dan 45 peserta awal
 *   tanpa menimpa data akun/profil/kelulusan yang sudah ada di live database.
 */
class KursusSertifikasiProductionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pastikan Template Sertifikat Resmi 2 Halaman tersedia
        $wasitTpl = SertifikatTemplate::updateOrCreate(
            ['kode_template' => 'KURSUS_WASIT_2026'],
            [
                'nama_template' => 'Template Resmi Sertifikat Kursus Wasit PBVSI (2 Halaman)',
                'tipe_sertifikat' => 'KURSUS_WASIT',
                'blade_view' => 'sertifikat.templates.kursus_2hal',
                'background_image_path' => 'assets/sertifikat/images/bg-sertifikat-kursus-pbvsi.jpg',
                'orientasi' => 'P',
                'text_header' => 'PENGURUS PUSAT PERSATUAN BOLAVOLI SELURUH INDONESIA',
                'asset_logo_kanan' => 'assets/sertifikat/images/logo-pbvsi-big.png',
                'asset_ttd_kiri' => 'assets/sertifikat/images/ttd_imam_stempel_new-2.png',
                'asset_ttd_kanan' => 'assets/sertifikat/images/ttd/ttd-adang-ginanjar.png',
                'is_active' => true,
            ]
        );

        $pelatihTpl = SertifikatTemplate::updateOrCreate(
            ['kode_template' => 'KURSUS_PELATIH_2026'],
            [
                'nama_template' => 'Template Resmi Sertifikat Kursus Pelatih PBVSI (2 Halaman)',
                'tipe_sertifikat' => 'KURSUS_PELATIH',
                'blade_view' => 'sertifikat.templates.kursus_2hal',
                'background_image_path' => 'assets/sertifikat/images/bg-sertifikat-kursus-pbvsi.jpg',
                'orientasi' => 'P',
                'text_header' => 'PENGURUS PUSAT PERSATUAN BOLAVOLI SELURUH INDONESIA',
                'asset_logo_kanan' => 'assets/sertifikat/images/logo-pbvsi-big.png',
                'asset_ttd_kiri' => 'assets/sertifikat/images/ttd_imam_stempel_new-2.png',
                'asset_ttd_kanan' => 'assets/sertifikat/images/ttd/ttd-adang-ginanjar.png',
                'is_active' => true,
            ]
        );

        // 2. Pastikan Permission & Menu Dinamis tersedia
        $permPortal = Permission::firstOrCreate(
            ['name' => 'sertifikasi.portal'],
            ['guard_name' => 'web', 'display_name' => 'Akses Portal Sertifikasi Wasit & Pelatih']
        );
        $permSertifikatManage = Permission::firstOrCreate(
            ['name' => 'sertifikat.manage'],
            ['guard_name' => 'web', 'display_name' => 'Manajemen Sertifikat (Admin)']
        );
        $permKursusManage = Permission::firstOrCreate(
            ['name' => 'kursus.manage'],
            ['guard_name' => 'web', 'display_name' => 'Manajemen Kursus & Pelatihan (Admin)']
        );

        $superadminRole = Role::where('name', 'superadmin')->first();
        if ($superadminRole) {
            $superadminRole->permissions()->syncWithoutDetaching([$permSertifikatManage->id, $permKursusManage->id]);
        }

        foreach (['wasit', 'pelatih'] as $roleName) {
            $r = Role::where('name', $roleName)->first();
            if ($r) {
                $r->permissions()->syncWithoutDetaching([$permPortal->id]);
            }
        }

        // Hapus menu root lama jika sebelumnya pernah dibuat sebagai single menu
        Menu::where('route_name', 'kursus.admin.index')->whereNull('parent_id')->delete();

        $parentKursus = Menu::updateOrCreate(
            ['title' => 'Manajemen Kursus/Pelatihan', 'parent_id' => null],
            [
                'route_name' => null,
                'url' => '#!',
                'icon' => 'fa-solid fa-graduation-cap',
                'permission_key' => 'kursus.manage',
                'order' => 44,
                'is_active' => true,
                'target' => '_self',
            ]
        );

        Menu::updateOrCreate(
            ['route_name' => 'kursus.admin.index', 'parent_id' => $parentKursus->id],
            [
                'title' => 'Data Kursus/Pelatihan',
                'url' => '/admin/kursus',
                'icon' => 'fa-solid fa-chalkboard',
                'permission_key' => 'kursus.manage',
                'order' => 1,
                'is_active' => true,
                'target' => '_self',
            ]
        );

        Menu::updateOrCreate(
            ['route_name' => 'kursus.admin.peserta.index', 'parent_id' => $parentKursus->id],
            [
                'title' => 'Data Peserta Kursus',
                'url' => '/admin/kursus/peserta',
                'icon' => 'fa-solid fa-users',
                'permission_key' => 'kursus.manage',
                'order' => 2,
                'is_active' => true,
                'target' => '_self',
            ]
        );

        Menu::updateOrCreate(
            ['route_name' => 'kursus.admin.sertifikat.index', 'parent_id' => $parentKursus->id],
            [
                'title' => 'Data Sertifikat',
                'url' => '/admin/kursus/sertifikat',
                'icon' => 'fa-solid fa-certificate',
                'permission_key' => 'kursus.manage',
                'order' => 3,
                'is_active' => true,
                'target' => '_self',
            ]
        );

        Menu::updateOrCreate(
            ['route_name' => 'sertifikasi.portal', 'parent_id' => null],
            [
                'title' => 'Sertifikasi Saya',
                'url' => '/sertifikasi-saya',
                'icon' => 'fa-solid fa-award',
                'permission_key' => 'sertifikasi.portal',
                'order' => 2,
                'is_active' => true,
                'target' => '_self',
            ]
        );

        MenuService::clearCache();

        // 3. Import 9 Kegiatan Kursus 2026 & Materi (non-destructive)
        $rolePelatih = Role::where('name', 'pelatih')->first();
        $pengprovList = Pengprov::all();

        $findPengprovId = function (?string $label) use ($pengprovList): ?int {
            if (!$label) {
                return null;
            }
            $needle = Str::upper(trim($label));
            foreach ($pengprovList as $p) {
                $hay = Str::upper($p->nama_pengprov);
                if (Str::contains($hay, $needle) || Str::contains($needle, str_replace('PENGPROV ', '', $hay))) {
                    return $p->id;
                }
            }
            return null;
        };

        $kegiatanList = [
            [
                'nama_kegiatan' => 'Kursus Pelatih Bolavoli Tingkat Nasional - Lubuklinggau (Juni 2026)',
                'bidang_kursus' => 'PELATIH',
                'kategori_bidang' => 'INDOOR',
                'level_tingkat' => 'Nasional',
                'pengprov_id' => $findPengprovId('SUMATERA SELATAN'),
                'lokasi_kursus' => 'Hotel Dewinda, Lubuklinggau - Sumatera Selatan',
                'zona_daerah' => 'SUMATERA',
                'tanggal_mulai' => '2026-06-22',
                'tanggal_selesai' => '2026-06-28',
                'tanggal_label' => '22 - 28 Juni 2026',
                'biaya_pendaftaran' => 4000000,
                'status_kegiatan' => 'SELESAI',
                'template_id' => $pelatihTpl->id,
                'surat_tugas_status' => 'SUDAH DITERIMA',
                'narasumber' => [
                    ['nama' => 'I Made Sudarma, S.Pd, M.Fis', 'peran' => 'Utama', 'hp' => '081236377222'],
                    ['nama' => 'Juliardi', 'peran' => 'Pendamping', 'hp' => '-'],
                ],
                'ketua_umum_nama' => 'Drs. IMAM SUDJARWO, M.Si',
                'ketua_umum_jabatan' => 'Komisaris Jenderal Polisi (P)',
                'ketua_binpres_nama' => 'Drs. ADANG GINANJAR',
                'ketua_binpres_jabatan' => 'Irjen Polisi (P)',
            ],
            [
                'nama_kegiatan' => 'Kursus Wasit Bolavoli Tingkat Nasional - Maluku Utara (Juni 2026)',
                'bidang_kursus' => 'WASIT',
                'kategori_bidang' => 'INDOOR',
                'level_tingkat' => 'Nasional',
                'pengprov_id' => $findPengprovId('MALUKU UTARA'),
                'lokasi_kursus' => 'Asrama Haji, Kota Ternate - Maluku Utara',
                'zona_daerah' => 'TIMUR',
                'tanggal_mulai' => '2026-06-17',
                'tanggal_selesai' => '2026-06-23',
                'tanggal_label' => '17 - 23 Juni 2026',
                'biaya_pendaftaran' => 4000000,
                'status_kegiatan' => 'SELESAI',
                'template_id' => $wasitTpl->id,
                'surat_tugas_status' => 'SUDAH DITERIMA',
                'narasumber' => [
                    ['nama' => 'Rudy Dwiprana', 'peran' => 'Staf Pengajar', 'hp' => '081252711558'],
                    ['nama' => 'I Made Sudiasa Adnyana', 'peran' => 'Staf Pengajar', 'hp' => '08123940441'],
                ],
                'ketua_umum_nama' => 'Drs. IMAM SUDJARWO, M.Si',
                'ketua_umum_jabatan' => 'Komisaris Jenderal Polisi (P)',
                'ketua_binpres_nama' => 'Drs. ADANG GINANJAR',
                'ketua_binpres_jabatan' => 'Irjen Polisi (P)',
            ],
            [
                'nama_kegiatan' => 'Kursus Wasit / Pelatih Bolavoli Tingkat Daerah - Maluku (Juni 2026)',
                'bidang_kursus' => 'WASIT',
                'kategori_bidang' => 'INDOOR',
                'level_tingkat' => 'Daerah',
                'pengprov_id' => $findPengprovId('MALUKU'),
                'lokasi_kursus' => 'Maluku',
                'zona_daerah' => 'TIMUR',
                'tanggal_mulai' => '2026-06-25',
                'tanggal_selesai' => '2026-06-30',
                'tanggal_label' => '25 - 30 Juni 2026',
                'biaya_pendaftaran' => 0,
                'status_kegiatan' => 'SELESAI',
                'template_id' => $wasitTpl->id,
                'surat_tugas_status' => null,
                'narasumber' => [],
                'ketua_umum_nama' => 'Drs. IMAM SUDJARWO, M.Si',
                'ketua_umum_jabatan' => 'Komisaris Jenderal Polisi (P)',
                'ketua_binpres_nama' => 'Drs. ADANG GINANJAR',
                'ketua_binpres_jabatan' => 'Irjen Polisi (P)',
            ],
            [
                'nama_kegiatan' => 'Kursus Wasit Bolavoli Tingkat Nasional - Kalimantan Barat (Juni 2026)',
                'bidang_kursus' => 'WASIT',
                'kategori_bidang' => 'INDOOR',
                'level_tingkat' => 'Nasional',
                'pengprov_id' => $findPengprovId('KALIMANTAN BARAT'),
                'lokasi_kursus' => 'Hotel 95, Pontianak - Kalimantan Barat',
                'zona_daerah' => 'KALIMANTAN',
                'tanggal_mulai' => '2026-06-23',
                'tanggal_selesai' => '2026-06-29',
                'tanggal_label' => '23 - 29 Juni 2026',
                'biaya_pendaftaran' => 4800000,
                'status_kegiatan' => 'SELESAI',
                'template_id' => $wasitTpl->id,
                'surat_tugas_status' => 'SUDAH DITERIMA',
                'narasumber' => [
                    ['nama' => 'Sudjianto Adji Asmarto', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                    ['nama' => 'Matsuri', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                ],
                'ketua_umum_nama' => 'Drs. IMAM SUDJARWO, M.Si',
                'ketua_umum_jabatan' => 'Komisaris Jenderal Polisi (P)',
                'ketua_binpres_nama' => 'Drs. ADANG GINANJAR',
                'ketua_binpres_jabatan' => 'Irjen Polisi (P)',
            ],
            [
                'nama_kegiatan' => 'Kursus Wasit Bolavoli Tingkat Nasional - Sulawesi Tenggara (Juli 2026)',
                'bidang_kursus' => 'WASIT',
                'kategori_bidang' => 'INDOOR',
                'level_tingkat' => 'Nasional',
                'pengprov_id' => $findPengprovId('SULAWESI TENGGARA'),
                'lokasi_kursus' => 'Hotel Fortune, Kendari - Sulawesi Tenggara',
                'zona_daerah' => 'SULAWESI',
                'tanggal_mulai' => '2026-07-12',
                'tanggal_selesai' => '2026-07-18',
                'tanggal_label' => '12 - 18 Juli 2026',
                'biaya_pendaftaran' => 5000000,
                'status_kegiatan' => 'SELESAI',
                'template_id' => $wasitTpl->id,
                'surat_tugas_status' => 'SUDAH DITERIMA',
                'narasumber' => [
                    ['nama' => 'Sudjianto Adji Asmarto', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                    ['nama' => 'Indra Muflih', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                ],
                'ketua_umum_nama' => 'Drs. IMAM SUDJARWO, M.Si',
                'ketua_umum_jabatan' => 'Komisaris Jenderal Polisi (P)',
                'ketua_binpres_nama' => 'Drs. ADANG GINANJAR',
                'ketua_binpres_jabatan' => 'Irjen Polisi (P)',
            ],
            [
                'nama_kegiatan' => 'Kursus Pelatih Bolavoli Tingkat Nasional - Kota Ambon (Sept 2026)',
                'bidang_kursus' => 'PELATIH',
                'kategori_bidang' => 'INDOOR',
                'level_tingkat' => 'Nasional',
                'pengprov_id' => $findPengprovId('MALUKU'),
                'lokasi_kursus' => 'Kota Ambon - Maluku',
                'zona_daerah' => 'TIMUR',
                'tanggal_mulai' => '2026-09-13',
                'tanggal_selesai' => '2026-09-20',
                'tanggal_label' => '13 - 20 September 2026',
                'biaya_pendaftaran' => 4500000,
                'status_kegiatan' => 'SELESAI',
                'template_id' => $pelatihTpl->id,
                'surat_tugas_status' => 'SUDAH DITERIMA',
                'narasumber' => [
                    ['nama' => 'Putut Marhaento', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                    ['nama' => 'Machfud Irsyada', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                ],
                'ketua_umum_nama' => 'Drs. IMAM SUDJARWO, M.Si',
                'ketua_umum_jabatan' => 'Komisaris Jenderal Polisi (P)',
                'ketua_binpres_nama' => 'Drs. ADANG GINANJAR',
                'ketua_binpres_jabatan' => 'Irjen Polisi (P)',
            ],
            [
                'nama_kegiatan' => 'Kursus Pelatih Bolavoli Tingkat Nasional - Aceh (Sept 2026)',
                'bidang_kursus' => 'PELATIH',
                'kategori_bidang' => 'INDOOR',
                'level_tingkat' => 'Nasional',
                'pengprov_id' => $findPengprovId('ACEH'),
                'lokasi_kursus' => 'Gedung LAN Batoh - Aceh',
                'zona_daerah' => 'SUMATERA',
                'tanggal_mulai' => '2026-09-15',
                'tanggal_selesai' => '2026-09-22',
                'tanggal_label' => '15 - 22 September 2026',
                'biaya_pendaftaran' => 5000000,
                'status_kegiatan' => 'SELESAI',
                'template_id' => $pelatihTpl->id,
                'surat_tugas_status' => null,
                'narasumber' => [
                    ['nama' => 'Gugi Gustaman', 'peran' => 'Staf Pengajar', 'hp' => '-'],
                ],
                'ketua_umum_nama' => 'Drs. IMAM SUDJARWO, M.Si',
                'ketua_umum_jabatan' => 'Komisaris Jenderal Polisi (P)',
                'ketua_binpres_nama' => 'Drs. ADANG GINANJAR',
                'ketua_binpres_jabatan' => 'Irjen Polisi (P)',
            ],
            [
                'nama_kegiatan' => 'Kursus Pelatih Bolavoli Tingkat Nasional - DKI Jakarta (Sept 2026)',
                'bidang_kursus' => 'PELATIH',
                'kategori_bidang' => 'INDOOR',
                'level_tingkat' => 'Nasional',
                'pengprov_id' => $findPengprovId('DKI JAKARTA'),
                'lokasi_kursus' => 'DKI Jakarta',
                'zona_daerah' => 'JAWA',
                'tanggal_mulai' => '2026-09-01',
                'tanggal_selesai' => '2026-09-07',
                'tanggal_label' => '1 - 7 September 2026',
                'biaya_pendaftaran' => 4500000,
                'status_kegiatan' => 'SELESAI',
                'template_id' => $pelatihTpl->id,
                'surat_tugas_status' => null,
                'narasumber' => [],
                'ketua_umum_nama' => 'Drs. IMAM SUDJARWO, M.Si',
                'ketua_umum_jabatan' => 'Komisaris Jenderal Polisi (P)',
                'ketua_binpres_nama' => 'Drs. ADANG GINANJAR',
                'ketua_binpres_jabatan' => 'Irjen Polisi (P)',
            ],
            [
                'nama_kegiatan' => 'Kursus Pelatih Bolavoli Tingkat Nasional - Lubuklinggau (Okt 2026)',
                'bidang_kursus' => 'PELATIH',
                'kategori_bidang' => 'INDOOR',
                'level_tingkat' => 'Nasional',
                'pengprov_id' => $findPengprovId('SUMATERA SELATAN'),
                'lokasi_kursus' => 'Hotel Dewinda, Lubuklinggau - Sumatera Selatan',
                'zona_daerah' => 'SUMATERA',
                'tanggal_mulai' => '2026-10-18',
                'tanggal_selesai' => '2026-10-24',
                'tanggal_label' => '18 - 24 Oktober 2026',
                'biaya_pendaftaran' => 0,
                'status_kegiatan' => 'SELESAI',
                'template_id' => $pelatihTpl->id,
                'surat_tugas_status' => null,
                'narasumber' => [],
                'ketua_umum_nama' => 'Drs. IMAM SUDJARWO, M.Si',
                'ketua_umum_jabatan' => 'Komisaris Jenderal Polisi (P)',
                'ketua_binpres_nama' => 'Drs. ADANG GINANJAR',
                'ketua_binpres_jabatan' => 'Irjen Polisi (P)',
            ],
        ];

        $materiWasit = [
            ['Perkembangan Permainan Bolavoli', 2],
            ['Sejarah Perwasitan Bolavoli', 2],
            ['Dasar Dan Kode Etik Perwasitan', 2],
            ['Organisasi PBVSI / FIVB', 2],
            ['Interpretasi / Peraturan Permainan', 18],
            ['Teknik Permainan Bolavoli', 4],
            ['Isyarat Tangan Wasit', 4],
            ['Administrasi / Sistem Pertandingan', 6],
            ['Pengisian Score Sheet', 6],
            ['Leadership (Kepemimpinan) Olah Raga', 2],
            ['Praktek Mewasiti', 40],
            ['Diskusi', 6],
            ['Ujian Lisan / Tertulis', 8],
            ['Ujian Praktek', 14],
        ];

        $materiPelatih = [
            ['Teori Teknik Dasar Bolavoli', 4],
            ['Praktek Teknik Dasar Bolavoli', 8],
            ['Metode Latihan Bolavoli/Drilling', 24],
            ['Teori Taktik & Strategi', 6],
            ['Praktek Taktik & Strategi', 4],
            ['Teknik Lanjutan', 4],
            ['Penyusunan Program Latihan', 8],
            ['Pembinaan Kondisi Fisik', 8],
            ['Tes Pengukuran Fisik & Ketrampilan Bolavoli', 3],
            ['Administrasi & Organisasi Pertandingan', 4],
            ['Statistik Bolavoli', 2],
            ['Peraturan Permainan & Perwasitan', 8],
            ['Psikologi Olahraga', 2],
            ['Gizi Olahraga', 2],
            ['Perawatan Cidera Olahraga', 2],
            ['Sejarah & Perkembangan Bolavoli', 2],
            ['Organisasi PBVSI & FIVB', 1],
            ['Peraturan Mutasi Pemain', 1],
            ['Kode Etik Pelatih', 2],
            ['Bolavoli Mini', 4],
            ['Bolavoli Pasir', 4],
            ['Motor Learning', 2],
            ['Diskusi', 4],
            ['Ujian Teori & Praktek', 12],
        ];

        $kegiatanByKey = [];
        foreach ($kegiatanList as $item) {
            // Hanya buat jika belum ada; jika sudah ada, jangan timpa narasumber/ttd yang mungkin sudah diedit admin live
            $kegiatan = KursusKegiatan::firstOrCreate(
                ['nama_kegiatan' => $item['nama_kegiatan']],
                $item
            );
            if (empty($kegiatan->template_id)) {
                $kegiatan->template_id = $item['template_id'];
                $kegiatan->save();
            }
            $kegiatanByKey[$item['nama_kegiatan']] = $kegiatan;

            if ($kegiatan->materis()->count() === 0) {
                $materiSource = $kegiatan->bidang_kursus === 'WASIT' ? $materiWasit : $materiPelatih;
                foreach ($materiSource as $idx => [$judul, $jam]) {
                    KursusMateri::create([
                        'kegiatan_id' => $kegiatan->id,
                        'judul_materi' => $judul,
                        'jam_pelajaran' => $jam,
                        'urutan' => $idx + 1,
                    ]);
                }
            }
        }

        $importPeserta = function (KursusKegiatan $kegiatan, array $rows) use ($rolePelatih, $findPengprovId) {
            foreach ($rows as $row) {
                $nikRaw = (string) ($row['nik'] ?? '');
                $nikClean = preg_replace('/[^0-9]/', '', $nikRaw);
                $nama = trim($row['nama']);
                $hpClean = trim((string) ($row['hp'] ?? ''));
                $emailRaw = trim((string) ($row['email'] ?? ''));
                $emailValid = filter_var($emailRaw, FILTER_VALIDATE_EMAIL) ? strtolower($emailRaw) : null;

                // Cari user eksisting: NIK -> Email (jika bukan kolektif) -> No HP 9 digit terakhir
                $user = null;
                if ($nikClean !== '') {
                    $user = UserProfile::where('nik', $nikClean)->first()?->user;
                }
                if (!$user && $emailValid && empty($row['_shared_email'])) {
                    $user = User::where('email', $emailValid)->first();
                }
                if (!$user && $hpClean !== '') {
                    $hpDigits = preg_replace('/[^0-9]/', '', $hpClean);
                    if (strlen($hpDigits) >= 9) {
                        $hpSuffix = substr($hpDigits, -9);
                        $user = User::whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '.', '') LIKE ?", ['%' . $hpSuffix])->first();
                    }
                }

                if (!$user) {
                    $baseSlug = Str::slug(Str::limit($nama, 24, ''), '.');
                    $username = 'pelatih.' . $baseSlug . '.' . substr(md5($nama . $nikClean . $kegiatan->id), 0, 4);
                    $userEmail = $emailValid && !User::where('email', $emailValid)->exists()
                        ? $emailValid
                        : ($username . '@pending.pbvsi.or.id');

                    $user = User::create([
                        'uuid' => (string) Str::uuid(),
                        'name' => $nama,
                        'username' => $username,
                        'email' => $userEmail,
                        'phone' => $hpClean ?: null,
                        'password' => Hash::make(Str::random(16)),
                        'is_active' => true,
                    ]);
                }

                if ($rolePelatih) {
                    $user->roles()->syncWithoutDetaching([$rolePelatih->id]);
                }

                // Isi foto lokal jika user belum punya avatar_path (langsung terbaca via BunnyCDNService::getUrl tanpa blocking HTTP saat seeding)
                $fotoPathFinal = $user->avatar_path;
                if (empty($fotoPathFinal) && !empty($row['foto_local'])) {
                    $fotoPathFinal = $row['foto_local'];
                    $user->avatar_path = $fotoPathFinal;
                    $user->save();
                }

                $jk = null;
                $jkRaw = Str::upper((string) ($row['jk'] ?? ''));
                if (Str::contains($jkRaw, ['LAKI', 'PRIA'])) {
                    $jk = 'L';
                } elseif (Str::contains($jkRaw, ['PEREMPUAN', 'WANITA'])) {
                    $jk = 'P';
                }

                $profile = UserProfile::firstOrNew(['user_id' => $user->id]);
                if (empty($profile->nik) && $nikClean !== '') {
                    $profile->nik = $nikClean;
                }
                $ktpPathFinal = $profile->ktp_path;
                if (empty($ktpPathFinal) && !empty($row['ktp_local'])) {
                    $ktpPathFinal = $row['ktp_local'];
                    $profile->ktp_path = $ktpPathFinal;
                }
                if (empty($profile->jenis_kelamin) && $jk) {
                    $profile->jenis_kelamin = $jk;
                }
                if (empty($profile->tempat_lahir) && !empty($row['tempat_lahir'])) {
                    $profile->tempat_lahir = $row['tempat_lahir'];
                }
                if (empty($profile->tanggal_lahir) && !empty($row['tanggal_lahir'])) {
                    $profile->tanggal_lahir = $row['tanggal_lahir'];
                }
                if (empty($profile->verification_status)) {
                    $profile->verification_status = 'PENDING';
                }
                $profile->save();

                $pengprovId = $findPengprovId($row['daerah'] ?? null) ?? $kegiatan->pengprov_id;
                Pelatih::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'pengprov_id' => $pengprovId,
                        'tingkat_pelatih' => $kegiatan->level_tingkat,
                        'status_aktif' => true,
                    ]
                );

                // firstOrCreate: jangan menimpa status_kelulusan / claimed_at yang sudah diproses di live
                KursusPeserta::firstOrCreate(
                    [
                        'kegiatan_id' => $kegiatan->id,
                        'user_id' => $user->id,
                    ],
                    [
                        'activation_token' => Str::random(40),
                        'asal_daerah' => $row['daerah'] ?? null,
                        'nik_import' => $nikClean ?: $nikRaw,
                        'no_hp_import' => $hpClean ?: null,
                        'email_import' => $emailRaw ?: null,
                        'foto_import_path' => $fotoPathFinal,
                        'ktp_import_path' => $ktpPathFinal,
                        'status_pembayaran' => 'LUNAS',
                        'status_kelulusan' => 'PENDING',
                    ]
                );
            }
        };

        // 4. Import 26 Peserta Kursus Pelatih Nasional Ambon (Sept 2026)
        $ambonKegiatan = $kegiatanByKey['Kursus Pelatih Bolavoli Tingkat Nasional - Kota Ambon (Sept 2026)'] ?? null;
        $csvPath = public_path('uploads/kursus/ambon-2026/daftar_peserta_ambon.csv');
        if ($ambonKegiatan && file_exists($csvPath)) {
            $rows = [];
            if (($handle = fopen($csvPath, 'r')) !== false) {
                fgetcsv($handle);
                while (($data = fgetcsv($handle)) !== false) {
                    if (count($data) < 7) {
                        continue;
                    }
                    $fotoRel = !empty($data[7]) ? 'uploads/kursus/ambon-2026/' . str_replace('Foto/', 'foto/', $data[7]) : null;
                    $ktpRel = !empty($data[8]) ? 'uploads/kursus/ambon-2026/' . str_replace('KTP/', 'ktp/', $data[8]) : null;
                    $rows[] = [
                        'nama' => $data[1],
                        'nik' => $data[2],
                        'daerah' => $data[3],
                        'jk' => $data[4],
                        'hp' => $data[5],
                        'email' => $data[6],
                        'foto_local' => $fotoRel,
                        'ktp_local' => $ktpRel,
                    ];
                }
                fclose($handle);
            }
            $importPeserta($ambonKegiatan, $rows);
        }

        // 5. Import 19 Peserta Kursus Pelatih Nasional Lubuklinggau (18 - 24 Okt 2026)
        $lubukKegiatan = $kegiatanByKey['Kursus Pelatih Bolavoli Tingkat Nasional - Lubuklinggau (Okt 2026)'] ?? null;
        if ($lubukKegiatan) {
            $lubukRows = [
                ['nama' => 'H. Edi Wijaya, S.T.', 'tempat_lahir' => 'Lohsari', 'tanggal_lahir' => '1989-02-12', 'jk' => 'Laki-laki', 'nik' => '1222021202890001', 'hp' => '082165023666', 'email' => 'abil96814@gmail.com', 'daerah' => 'Bengkulu'],
                ['nama' => 'Alviolita Iva Noviana, S.H.', 'tempat_lahir' => 'Bengkulu', 'tanggal_lahir' => '1991-06-06', 'jk' => 'Perempuan', 'nik' => '1771064606910009', 'hp' => '085268776691', 'email' => 'alviolitawahyu91@gmail.com', 'daerah' => 'Bengkulu'],
                ['nama' => 'Popo Hartopo, S.Sos.', 'tempat_lahir' => 'Curup', 'tanggal_lahir' => '1983-07-17', 'jk' => 'Laki-laki', 'nik' => '1702091707830002', 'hp' => '082281202583', 'email' => 'popoh647@gmail.com', 'daerah' => 'Bengkulu'],
                ['nama' => 'Rizki Anugrah', 'tempat_lahir' => 'Tutut', 'tanggal_lahir' => '1993-05-07', 'jk' => 'Laki-laki', 'nik' => '190105070593001', 'hp' => '083125816252', 'email' => 'cahyaarila@gmail.com', 'daerah' => 'Bangka'],
                ['nama' => 'Jeny Ayu Arisandy P', 'tempat_lahir' => 'Padang', 'tanggal_lahir' => '2004-06-22', 'jk' => 'Perempuan', 'nik' => '1371046106040003', 'hp' => '081277554994', 'email' => 'jenyayuarisandy@icloud.com', 'daerah' => 'Sumatera Barat'],
                ['nama' => 'Zainal Arifin, S.Pd', 'tempat_lahir' => 'Sialang Rindang', 'tanggal_lahir' => '1995-06-03', 'jk' => 'Laki-laki', 'nik' => '1406040306940003', 'hp' => '082174356533', 'email' => 'zainalarifin0394@gmail.com', 'daerah' => 'Riau'],
                ['nama' => 'Hepi Dwi Afandi, S.Pd', 'tempat_lahir' => 'Pasir Agung', 'tanggal_lahir' => '1987-02-18', 'jk' => 'Laki-laki', 'nik' => '1406101802870001', 'hp' => '082283836918', 'email' => 'afhandi87@gmail.com', 'daerah' => 'Riau'],
                ['nama' => 'Nurhadi, S.Pd', 'tempat_lahir' => 'Aurstanding', 'tanggal_lahir' => '1986-07-05', 'jk' => 'Laki-laki', 'nik' => '1610050507890001', 'hp' => '085279793457', 'email' => 'hadipiece@gmail.com', 'daerah' => 'Sumatera Selatan'],
                ['nama' => 'Aznuar Syaied', 'tempat_lahir' => 'Palembang', 'tanggal_lahir' => '2005-08-22', 'jk' => 'Laki-laki', 'nik' => '1671132208050001', 'hp' => '082272223849', 'email' => 'aznuar12@gmail.com', 'daerah' => 'Sumatera Selatan'],
                ['nama' => 'Hasan', 'tempat_lahir' => 'Palembang', 'tanggal_lahir' => '1998-05-05', 'jk' => 'Laki-laki', 'nik' => '1671130501980009', 'hp' => '088975371416', 'email' => 'hb05011998@gmail.com', 'daerah' => 'Sumatera Selatan'],
                ['nama' => 'Ponizar', 'tempat_lahir' => 'Lampung', 'tanggal_lahir' => '1985-09-09', 'jk' => 'Laki-laki', 'nik' => '1603050909850002', 'hp' => '082177755565', 'email' => 'Ponizar88@gmail.com', 'daerah' => 'Sumatera Selatan'],
                ['nama' => 'Hendri, S.Pd', 'tempat_lahir' => 'Mandi Aur', 'tanggal_lahir' => '1990-06-19', 'jk' => 'Laki-laki', 'nik' => '1605031905900003', 'hp' => '082261921994', 'email' => 'hendrialia22@gmail.com', 'daerah' => 'Sumatera Selatan'],
                ['nama' => 'Musadek', 'tempat_lahir' => 'Lahat', 'tanggal_lahir' => '1986-01-02', 'jk' => 'Laki-laki', 'nik' => '1604100201860002', 'hp' => '082182305009', 'email' => 'pbvsiprovsumsel@gmail.com', 'daerah' => 'Sumatera Selatan', '_shared_email' => true],
                ['nama' => 'Wenky Wibowo', 'tempat_lahir' => 'Lubuklinggau', 'tanggal_lahir' => '2002-01-04', 'jk' => 'Laki-laki', 'nik' => '1673070401020006', 'hp' => '088272218737', 'email' => 'pbvsiprovsumsel@gmail.com', 'daerah' => 'Sumatera Selatan', '_shared_email' => true],
                ['nama' => 'Riska Fitria, S.Pd', 'tempat_lahir' => 'Palembang', 'tanggal_lahir' => '1993-07-02', 'jk' => 'Perempuan', 'nik' => '1671134207930006', 'hp' => '081367749377', 'email' => 'pbvsiprovsumsel@gmail.com', 'daerah' => 'Sumatera Selatan', '_shared_email' => true],
                ['nama' => 'Anggilia Karolina, A.Md.Kom', 'tempat_lahir' => 'Ulak Bandung', 'tanggal_lahir' => '1999-07-13', 'jk' => 'Perempuan', 'nik' => '1673015307990003', 'hp' => '081391830598', 'email' => 'pbvsiprovsumsel@gmail.com', 'daerah' => 'Sumatera Selatan', '_shared_email' => true],
                ['nama' => 'Elyzabeth, S.H.', 'tempat_lahir' => 'Batu Bandung', 'tanggal_lahir' => '1986-02-11', 'jk' => 'Perempuan', 'nik' => '1673065102860001', 'hp' => '081367546336', 'email' => 'pbvsiprovsumsel@gmail.com', 'daerah' => 'Sumatera Selatan', '_shared_email' => true],
                ['nama' => 'Dedy Aprian, S.E., MAP', 'tempat_lahir' => 'Palembang', 'tanggal_lahir' => '1975-03-31', 'jk' => 'Laki-laki', 'nik' => '1673013103750001', 'hp' => '082278263733', 'email' => 'pbvsiprovsumsel@gmail.com', 'daerah' => 'Sumatera Selatan', '_shared_email' => true],
                ['nama' => 'Angga Prayitno', 'tempat_lahir' => 'Palembang', 'tanggal_lahir' => '1991-08-06', 'jk' => 'Laki-laki', 'nik' => '1607100608910007', 'hp' => '082179439227', 'email' => 'pbvsiprovsumsel@gmail.com', 'daerah' => 'Sumatera Selatan', '_shared_email' => true],
            ];
            $importPeserta($lubukKegiatan, $lubukRows);
        }
    }
}
