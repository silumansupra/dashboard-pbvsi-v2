<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KursusMateri extends Model
{
    protected $table = 'kursus_materi';
    public $timestamps = false;

    protected $fillable = [
        'kegiatan_id',
        'judul_materi',
        'deskripsi',
        'jam_pelajaran',
        'file_path',
        'urutan',
        'created_at',
    ];

    protected $casts = [
        'jam_pelajaran' => 'integer',
        'urutan' => 'integer',
        'created_at' => 'datetime',
    ];

    public function kegiatan()
    {
        return $this->belongsTo(KursusKegiatan::class, 'kegiatan_id');
    }
}
