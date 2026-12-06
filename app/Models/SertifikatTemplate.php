<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SertifikatTemplate extends Model
{
    protected $table = 'sertifikat_template';

    protected $fillable = [
        'kode_template',
        'nama_template',
        'tipe_sertifikat',
        'edisi_id',
        'kegiatan_kursus_id',
        'background_image_path',
        'blade_view',
        'orientasi',
        'text_header',
        'text_subheader',
        'text_description',
        'text_bottom_1',
        'text_bottom_2',
        'asset_logo_kanan',
        'asset_ttd_kiri',
        'asset_ttd_kanan',
        'legacy_turnamen_id',
        'layout_config',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'layout_config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function edisi()
    {
        return $this->belongsTo(Edisi::class, 'edisi_id');
    }

    public function sertifikatTerbit()
    {
        return $this->hasMany(SertifikatTerbit::class, 'template_id');
    }
}
