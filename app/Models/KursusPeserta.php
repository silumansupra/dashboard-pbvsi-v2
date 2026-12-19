<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KursusPeserta extends Model
{
    protected $table = 'kursus_peserta';

    protected $fillable = [
        'kegiatan_id',
        'user_id',
        'activation_token',
        'wa_sent_at',
        'email_sent_at',
        'claimed_at',
        'asal_daerah',
        'nik_import',
        'no_hp_import',
        'email_import',
        'foto_import_path',
        'ktp_import_path',
        'sertifikat_daerah',
        'rekomendasi',
        'status_pembayaran',
        'nilai_pretest',
        'nilai_posttest',
        'nilai_praktek',
        'nilai_akhir',
        'status_kelulusan',
        'catatan',
        'metadata',
    ];

    protected $casts = [
        'wa_sent_at' => 'datetime',
        'email_sent_at' => 'datetime',
        'claimed_at' => 'datetime',
        'nilai_pretest' => 'decimal:2',
        'nilai_posttest' => 'decimal:2',
        'nilai_praktek' => 'decimal:2',
        'nilai_akhir' => 'decimal:2',
        'metadata' => 'array',
    ];

    public function kegiatan()
    {
        return $this->belongsTo(KursusKegiatan::class, 'kegiatan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sertifikat()
    {
        return $this->hasOne(SertifikatTerbit::class, 'kegiatan_kursus_id', 'kegiatan_id')
            ->where('user_id', $this->user_id);
    }

    public function getWhatsappNumberAttribute(): ?string
    {
        $raw = $this->user?->phone ?: $this->no_hp_import;
        if (!$raw) {
            return null;
        }
        $digits = preg_replace('/[^0-9]/', '', $raw);
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (!str_starts_with($digits, '62') && strlen($digits) >= 9) {
            $digits = '62' . $digits;
        }
        return $digits ?: null;
    }

    public function getResolvedEmailAttribute(): ?string
    {
        $email = trim((string) ($this->user?->email ?: $this->email_import));
        return $email !== '' ? $email : null;
    }

    public function getHasRealEmailAttribute(): bool
    {
        $email = $this->resolved_email;
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        return !str_ends_with(strtolower($email), '@pending.pbvsi.or.id');
    }

    public function getIsKycVerifiedAttribute(): bool
    {
        return strtoupper((string) $this->user?->profile?->verification_status) === 'VERIFIED';
    }

    public function getCanDownloadCertificateAttribute(): bool
    {
        if ($this->status_kelulusan !== 'LULUS' || !$this->is_kyc_verified) {
            return false;
        }

        $cert = $this->resolveSertifikat();
        return $cert !== null && (bool) $cert->status_aktif;
    }

    public function resolveSertifikat(): ?SertifikatTerbit
    {
        if (!$this->user_id) {
            return null;
        }

        return SertifikatTerbit::where('kegiatan_kursus_id', $this->kegiatan_id)
            ->where('user_id', $this->user_id)
            ->first();
    }
}
