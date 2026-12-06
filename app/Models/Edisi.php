<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Edisi extends Model
{
    use SoftDeletes;
    protected $table = 'trn_edisi';
    protected $fillable = [
        'turnamen_id',
        'tahun',
        'slug_edisi',
        'nama_edisi',
        'tanggal_mulai',
        'tanggal_selesai',
        'kota_tuan_rumah',
        'venue_utama',
        'min_tanggal_lahir',
        'max_tanggal_lahir',
        'max_kuota_pemain',
        'status_edisi',
        'show_sertifikat_publik',
        'logo_sertifikat_path',
    ];

    protected function casts(): array
    {
        return [
            'show_sertifikat_publik' => 'boolean',
        ];
    }

    public function turnamen()
    {
        return $this->belongsTo(Turnamen::class, 'turnamen_id');
    }

    public function timPeserta()
    {
        return $this->hasMany(PesertaTim::class, 'edisi_id');
    }

    public function jadwalPertandingan()
    {
        return $this->hasMany(Jadwal::class, 'edisi_id');
    }

    public function sertifikatTemplates()
    {
        return $this->hasMany(SertifikatTemplate::class, 'edisi_id');
    }

    public function sertifikatTerbit()
    {
        return $this->hasMany(SertifikatTerbit::class, 'edisi_id');
    }
}
