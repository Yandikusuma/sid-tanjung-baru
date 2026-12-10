<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilDesa extends Model
{
    public const CREATED_AT = null;

    protected $table = 'profil_desa';

    protected $fillable = [
        'nama_desa',
        'kode_desa',
        'kecamatan',
        'kabupaten',
        'provinsi',
        'kode_pos',
        'alamat_kantor',
        'telepon',
        'email',
        'jam_pelayanan',
        'nama_kepala_desa',
        'nip_kepala_desa',
        'visi',
        'misi',
        'sejarah',
        'luas_wilayah',
        'batas_wilayah',
        'updated_by',
        'updated_at',
    ];

    protected $casts = [
        'batas_wilayah' => 'array',
        'updated_at' => 'datetime',
    ];

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
