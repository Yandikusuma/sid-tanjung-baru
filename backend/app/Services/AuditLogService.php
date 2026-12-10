<?php

namespace App\Services;

use App\Models\LogAktivitas;
use Illuminate\Support\Str;

class AuditLogService
{
    /**
     * Catat aktivitas penting sistem ke tabel log_aktivitas.
     * Stateless dan dapat digunakan bersama oleh Web Controller maupun API Controller.
     *
     * @param  array<string, mixed>|null  $dataKonteks
     */
    public function record(
        int $userId,
        string $aktivitas,
        string $modul,
        ?int $referensiId = null,
        ?string $ipAddress = null,
        ?string $deskripsi = null,
        ?array $dataKonteks = null,
    ): LogAktivitas {
        $resolvedIp = $ipAddress ?? request()?->ip();
        $userAgent = request()?->userAgent();

        return LogAktivitas::create([
            'user_id' => $userId,
            'aksi' => Str::limit($aktivitas, 80, ''),
            'entitas' => Str::limit($modul, 80, ''),
            'entitas_id' => $referensiId,
            'deskripsi' => $deskripsi ?? sprintf('[%s] %s', $modul, $aktivitas),
            'data_konteks' => $dataKonteks,
            'ip_address' => $resolvedIp,
            'user_agent' => $userAgent ? Str::limit($userAgent, 255, '') : null,
            'created_at' => now(),
        ]);
    }
}
