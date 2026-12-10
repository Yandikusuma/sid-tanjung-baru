<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengaduan extends Model
{
    public const STATUS_BARU = 'baru';
    public const STATUS_DIDISPOSISIKAN = 'didisposisikan';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DITOLAK = 'ditolak';

    protected $table = 'pengaduan';

    protected $fillable = [
        'kode_pengaduan',
        'user_id',
        'kategori',
        'judul',
        'deskripsi',
        'lokasi',
        'rt',
        'dusun',
        'foto_awal_path',
        'status',
        'ditugaskan_ke',
        'didisposisikan_oleh',
        'didisposisikan_at',
        'catatan_disposisi',
        'catatan_penolakan',
        'selesai_at',
    ];

    protected $casts = [
        'didisposisikan_at' => 'datetime',
        'selesai_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function petugasDitugaskan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditugaskan_ke');
    }

    public function pendisposisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'didisposisikan_oleh');
    }

    public function tanggapan(): HasMany
    {
        return $this->hasMany(TanggapanPengaduan::class, 'pengaduan_id');
    }
}
