<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SertifikatTerbit extends Model
{
    protected $table = 'sertifikat_terbit';

    protected $fillable = [
        'template_id',
        'nomor_sertifikat',
        'uuid_verifikasi',
        'penerima_tipe',
        'penerima_id',
        'user_id',
        'edisi_id',
        'peserta_tim_id',
        'kegiatan_kursus_id',
        'nama_penerima',
        'asal_instansi_tim',
        'provinsi_nama',
        'equipe',
        'jabatan_peran',
        'predikat',
        'reg_token',
        'tanggal_terbit',
        'qr_code_path',
        'pdf_file_path',
        'status_aktif',
        'legacy_source',
        'legacy_id',
        'legacy_en_number',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terbit' => 'date',
            'status_aktif' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function template()
    {
        return $this->belongsTo(SertifikatTemplate::class, 'template_id');
    }

    public function edisi()
    {
        return $this->belongsTo(Edisi::class, 'edisi_id');
    }

    public function pesertaTim()
    {
        return $this->belongsTo(PesertaTim::class, 'peserta_tim_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kegiatanKursus()
    {
        return $this->belongsTo(KursusKegiatan::class, 'kegiatan_kursus_id');
    }
}
