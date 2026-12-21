<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Masyarakat extends Model
{
    protected $table = 'masyarakat';

    protected $fillable = [
        'nik',
        'no_kk',
        'nama_lengkap',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'status_perkawinan',
        'pekerjaan',
        'kewarganegaraan',
        'pendidikan',
        'alamat',
        'rt',
        'rw',
        'kel_desa',
        'dusun',
        'status_penduduk',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
    ];

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'masyarakat_id');
    }

    public function pengajuanSurat(): HasMany
    {
        return $this->hasMany(PengajuanSurat::class, 'masyarakat_id');
    }
}
