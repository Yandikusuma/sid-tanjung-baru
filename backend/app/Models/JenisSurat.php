<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisSurat extends Model
{
    protected $table = 'jenis_surat';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'format_nomor',
        'syarat_lampiran',
        'skema_form',
        'template_pdf',
        'estimasi_hari',
        'aktif',
        'urutan',
    ];

    protected $casts = [
        'syarat_lampiran' => 'array',
        'skema_form' => 'array',
        'estimasi_hari' => 'integer',
        'aktif' => 'boolean',
        'urutan' => 'integer',
    ];

    public function pengajuanSurat(): HasMany
    {
        return $this->hasMany(PengajuanSurat::class, 'jenis_surat_id');
    }
}
