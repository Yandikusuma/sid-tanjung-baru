<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanSurat extends Model
{
    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';
    public const STATUS_PERLU_PERBAIKAN = 'perlu_perbaikan';
    public const STATUS_MENUNGGU_PERSETUJUAN = 'menunggu_persetujuan';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';

    protected $table = 'pengajuan_surat';

    protected $fillable = [
        'kode_pengajuan',
        'user_id',
        'masyarakat_id',
        'jenis_surat_id',
        'keperluan',
        'data_isian',
        'status',
        'catatan_staf',
        'catatan_kades',
        'diverifikasi_oleh',
        'diverifikasi_at',
        'disetujui_oleh',
        'disetujui_at',
        'nomor_surat',
        'qr_token',
        'kode_cetak',
        'file_pdf_path',
        'dicetak_count',
        'dicetak_pada',
        'dicetak_oleh',
        'jumlah_cetak',
    ];

    protected $casts = [
        'data_isian' => 'array',
        'diverifikasi_at' => 'datetime',
        'disetujui_at' => 'datetime',
        'dicetak_count' => 'integer',
        'dicetak_pada' => 'datetime',
        'jumlah_cetak' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function masyarakat(): BelongsTo
    {
        return $this->belongsTo(Masyarakat::class, 'masyarakat_id');
    }

    public function penduduk(): BelongsTo
    {
        return $this->masyarakat();
    }

    public function jenisSurat(): BelongsTo
    {
        return $this->belongsTo(JenisSurat::class, 'jenis_surat_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function pencetak(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicetak_oleh');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(LampiranSurat::class, 'pengajuan_surat_id');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusSurat::class, 'pengajuan_surat_id');
    }
}
