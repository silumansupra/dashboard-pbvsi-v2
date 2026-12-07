<?php

namespace App\Models;

use App\Traits\HasEncryptedId;
use Illuminate\Database\Eloquent\Model;

class KursusKegiatan extends Model
{
    use HasEncryptedId;

    protected $table = 'kursus_kegiatan';
    protected string $encryptionContext = 'kursus_kegiatan';

    protected $fillable = [
        'nama_kegiatan',
        'bidang_kursus',
        'kategori_bidang',
        'level_tingkat',
        'pengprov_id',
        'lokasi_kursus',
        'zona_daerah',
        'tanggal_mulai',
        'tanggal_selesai',
        'tanggal_label',
        'biaya_pendaftaran',
        'status_kegiatan',
        'template_id',
        'surat_tugas_path',
        'surat_tugas_status',
        'link_pendaftaran',
        'keterangan',
        'narasumber',
        'ketua_umum_nama',
        'ketua_umum_jabatan',
        'ketua_binpres_nama',
        'ketua_binpres_jabatan',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'biaya_pendaftaran' => 'decimal:2',
        'narasumber' => 'array',
    ];

    public function pengprov()
    {
        return $this->belongsTo(Pengprov::class, 'pengprov_id');
    }

    public function template()
    {
        return $this->belongsTo(SertifikatTemplate::class, 'template_id');
    }

    public function materis()
    {
        return $this->hasMany(KursusMateri::class, 'kegiatan_id')->orderBy('urutan')->orderBy('id');
    }

    public function pesertas()
    {
        return $this->hasMany(KursusPeserta::class, 'kegiatan_id');
    }

    public function sertifikats()
    {
        return $this->hasMany(SertifikatTerbit::class, 'kegiatan_kursus_id');
    }

    public function getTotalJamAttribute(): int
    {
        return (int) $this->materis->sum('jam_pelajaran');
    }

    public function getKategoriLabelAttribute(): string
    {
        return $this->kategori_bidang === 'VOLI_PANTAI' ? 'Bolavoli Pantai' : 'Bolavoli Indoor';
    }
}
