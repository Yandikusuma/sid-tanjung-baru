<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnggaranDesa extends Model
{
    protected $table = 'anggaran_desa';

    protected $fillable = [
        'tahun',
        'jenis',
        'bidang',
        'uraian',
        'anggaran',
        'realisasi',
        'sumber_dana',
        'keterangan',
        'status_publikasi',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'anggaran' => 'decimal:2',
        'realisasi' => 'decimal:2',
    ];

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
