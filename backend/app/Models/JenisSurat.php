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
        'aktif',
        'urutan',
    ];

    protected $casts = [
        'syarat_lampiran' => 'array',
        'skema_form' => 'array',
        'aktif' => 'boolean',
        'urutan' => 'integer',
    ];

    public function pengajuanSurat(): HasMany
    {
        return $this->hasMany(PengajuanSurat::class, 'jenis_surat_id');
    }
}
