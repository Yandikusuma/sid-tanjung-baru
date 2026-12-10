<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\User;

class NotifikasiService
{
    /**
     * Kirim satu notifikasi ke pengguna tertentu pada tabel notifikasi.
     */
    public function send(
        int $userId,
        string $judul,
        string $pesan,
        string $tipe,
        ?int $referensiId = null,
        ?string $referensiTipe = null,
    ): Notifikasi {
        return Notifikasi::create([
            'user_id' => $userId,
            'judul' => $judul,
            'pesan' => $pesan,
            'tipe' => $tipe,
            'referensi_tipe' => $referensiTipe,
            'referensi_id' => $referensiId,
            'dibaca_at' => null,
            'created_at' => now(),
        ]);
    }

    /**
     * Kirim notifikasi ke seluruh pengguna aktif dengan role tertentu.
     */
    public function notifyRole(
        string $role,
        string $judul,
        string $pesan,
        string $tipe,
        ?int $referensiId = null,
        ?string $referensiTipe = null,
    ): void {
        $recipientIds = User::where('role', $role)
            ->where('status_akun', User::STATUS_AKTIF)
            ->pluck('id');

        foreach ($recipientIds as $recipientId) {
            $this->send(
                userId: (int) $recipientId,
                judul: $judul,
                pesan: $pesan,
                tipe: $tipe,
                referensiId: $referensiId,
                referensiTipe: $referensiTipe,
            );
        }
    }
}
