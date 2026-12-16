<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_MASYARAKAT = 'masyarakat';
    public const ROLE_RT_KADUS = 'rt_kadus';
    public const ROLE_STAF_DESA = 'staf_desa';
    public const ROLE_KEPALA_DESA = 'kepala_desa';

    public const ROLES = [
        self::ROLE_MASYARAKAT,
        self::ROLE_RT_KADUS,
        self::ROLE_STAF_DESA,
        self::ROLE_KEPALA_DESA,
    ];

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_AKTIF = 'aktif';
    public const STATUS_NONAKTIF = 'nonaktif';

    public const STATUSES = [
        self::STATUS_MENUNGGU,
        self::STATUS_AKTIF,
        self::STATUS_NONAKTIF,
    ];

    protected $table = 'users';

    protected $fillable = [
        'masyarakat_id',
        'nama',
        'nik',
        'email',
        'no_hp',
        'password',
        'role',
        'wilayah_rt',
        'wilayah_dusun',
        'status_akun',
        'catatan_verifikasi',
        'verified_by',
        'verified_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'verified_at' => 'datetime',
        'last_login_at' => 'datetime',
    ];

    public function masyarakat(): BelongsTo
    {
        return $this->belongsTo(Masyarakat::class, 'masyarakat_id');
    }

    public function penduduk(): BelongsTo
    {
        return $this->masyarakat();
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'verified_by');
    }

    public function pengajuanSurat(): HasMany
    {
        return $this->hasMany(PengajuanSurat::class, 'user_id');
    }

    public function suratDiverifikasi(): HasMany
    {
        return $this->hasMany(PengajuanSurat::class, 'diverifikasi_oleh');
    }

    public function suratDisetujui(): HasMany
    {
        return $this->hasMany(PengajuanSurat::class, 'disetujui_oleh');
    }

    public function lampiranDiunggah(): HasMany
    {
        return $this->hasMany(LampiranSurat::class, 'uploaded_by');
    }

    public function riwayatStatusSurat(): HasMany
    {
        return $this->hasMany(RiwayatStatusSurat::class, 'aktor_id');
    }

    public function pengaduan(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'user_id');
    }

    public function pengaduanDitugaskan(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'ditugaskan_ke');
    }

    public function pengaduanDidisposisikan(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'didisposisikan_oleh');
    }

    public function tanggapanPengaduan(): HasMany
    {
        return $this->hasMany(TanggapanPengaduan::class, 'user_id');
    }

    public function informasiPublik(): HasMany
    {
        return $this->hasMany(InformasiPublik::class, 'penulis_id');
    }

    public function anggaranDibuat(): HasMany
    {
        return $this->hasMany(AnggaranDesa::class, 'created_by');
    }

    public function anggaranDiperbarui(): HasMany
    {
        return $this->hasMany(AnggaranDesa::class, 'updated_by');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'user_id');
    }

    public function logAktivitas(): HasMany
    {
        return $this->hasMany(LogAktivitas::class, 'user_id');
    }
}
