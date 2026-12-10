<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LampiranSurat extends Model
{
    protected $table = 'lampiran_surat';

    protected $fillable = [
        'pengajuan_surat_id',
        'nama_syarat',
        'nama_file_asli',
        'file_path',
        'mime_type',
        'ukuran_byte',
        'uploaded_by',
    ];

    protected $casts = [
        'ukuran_byte' => 'integer',
    ];

    public function pengajuanSurat(): BelongsTo
    {
        return $this->belongsTo(PengajuanSurat::class, 'pengajuan_surat_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
