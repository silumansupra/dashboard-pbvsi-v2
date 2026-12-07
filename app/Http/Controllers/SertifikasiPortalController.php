<?php

namespace App\Http\Controllers;

use App\Models\KursusPeserta;
use App\Models\Pelatih;
use App\Models\SertifikatTerbit;
use App\Models\Wasit;
use App\Services\AuditLogService;
use App\Services\Sertifikat\SertifikatPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class SertifikasiPortalController extends Controller
{
    /**
     * Halaman Aktivasi Akun Peserta Kursus dari Link WhatsApp
     */
    public function showAktivasi(string $token)
    {
        $peserta = KursusPeserta::with(['kegiatan', 'user.profile'])
            ->where('activation_token', $token)
            ->first();

        if (!$peserta || !$peserta->user) {
            return redirect()->route('login')
                ->withErrors(['login' => 'Tautan aktivasi sertifikasi tidak valid atau sudah kedaluwarsa.']);
        }

        return view('kursus.portal.aktivasi', compact('peserta'));
    }

    /**
     * Proses Aktivasi Akun: Set Email Pribadi, No WA, dan Password Baru -> Auto Login -> Lengkapi Profil
     */
    public function submitAktivasi(Request $request, string $token)
    {
        $peserta = KursusPeserta::with(['kegiatan', 'user.profile'])
            ->where('activation_token', $token)
            ->firstOrFail();

        $user = $peserta->user;

        $validated = $request->validate([
            'email' => 'required|email|max:150|unique:core_users,email,' . $user->id,
            'phone' => 'required|string|max:25|regex:/^[0-9+ -]{9,25}$/',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'email.required' => 'Email pribadi aktif wajib diisi.',
            'email.unique' => 'Email tersebut sudah terdaftar pada akun lain.',
            'phone.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user->email = strtolower(trim($validated['email']));
        $user->phone = trim($validated['phone']);
        $user->password = Hash::make($validated['password']);
        $user->is_active = true;
        $user->email_verified_at = now();
        $user->save();

        $peserta->claimed_at = $peserta->claimed_at ?: now();
        $peserta->save();

        AuditLogService::log(
            'kursus.account_claimed',
            "Peserta kursus {$user->name} mengaktifkan akun via tautan WA untuk {$peserta->kegiatan?->nama_kegiatan}.",
            ['user' => $user]
        );

        Auth::login($user);
        $request->session()->regenerate();

        $kycStatus = strtoupper((string) $user->profile?->verification_status);
        if ($kycStatus !== 'VERIFIED') {
            return redirect()->route('profil.lengkapi')
                ->with('success', 'Akun berhasil diaktifkan! Silakan lengkapi/periksa data KTP dan pas foto 3x4 Anda untuk verifikasi.');
        }

        return redirect()->route('sertifikasi.portal')
            ->with('success', 'Akun berhasil diaktifkan.');
    }

    /**
     * Portal Sertifikasi Saya (Untuk Wasit & Pelatih)
     */
    public function index()
    {
        $user = Auth::user()->load(['profile.provinsi', 'profile.kabupaten']);

        $wasit = Wasit::with('pengprov')->where('user_id', $user->id)->first();
        $pelatih = Pelatih::with('pengprov')->where('user_id', $user->id)->first();

        $riwayatKursus = KursusPeserta::with(['kegiatan.pengprov', 'kegiatan.materis'])
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $sertifikatMap = SertifikatTerbit::with(['template'])
            ->where('user_id', $user->id)
            ->whereNotNull('kegiatan_kursus_id')
            ->get()
            ->keyBy('kegiatan_kursus_id');

        $kycStatus = strtoupper((string) ($user->profile?->verification_status ?: 'UNVERIFIED'));

        return view('kursus.portal.index', compact(
            'user',
            'wasit',
            'pelatih',
            'riwayatKursus',
            'sertifikatMap',
            'kycStatus'
        ));
    }

    /**
     * Download Sertifikat PDF 2 Halaman (Gate: Wajib KYC VERIFIED + LULUS + Sertifikat Aktif)
     */
    public function download(int $sertifikatId, SertifikatPdfService $pdfService)
    {
        $user = Auth::user()->load('profile');
        $sertifikat = SertifikatTerbit::with(['template', 'kegiatanKursus.materis'])
            ->where('id', $sertifikatId)
            ->where('user_id', $user->id)
            ->whereNotNull('kegiatan_kursus_id')
            ->firstOrFail();

        $kycStatus = strtoupper((string) ($user->profile?->verification_status ?: 'UNVERIFIED'));
        if ($kycStatus !== 'VERIFIED') {
            return back()->with('error', 'Unduhan sertifikat ditolak: Status verifikasi KYC & KTP Anda harus VERIFIED terlebih dahulu.');
        }

        $peserta = KursusPeserta::where('kegiatan_id', $sertifikat->kegiatan_kursus_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$peserta || $peserta->status_kelulusan !== 'LULUS') {
            return back()->with('error', 'Unduhan sertifikat ditolak: Status kelulusan kursus Anda belum dinyatakan LULUS.');
        }

        if (!$sertifikat->status_aktif) {
            return back()->with('error', 'Sertifikat ini sedang dinonaktifkan oleh admin.');
        }

        return response($pdfService->outputPdf($sertifikat, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Sertifikat-' . $sertifikat->nomor_sertifikat . '.pdf"',
        ]);
    }
}
