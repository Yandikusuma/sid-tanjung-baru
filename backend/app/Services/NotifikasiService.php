<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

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

    /**
     * Ambil daftar notifikasi milik pengguna (mendukung incremental polling via after_id).
     *
     * @return array{items: Collection<int, Notifikasi>, unread_count: int, latest_id: int|null}
     */
    public function listForUser(User $user, ?int $afterId = null, int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));

        $query = Notifikasi::where('user_id', $user->id);

        if ($afterId !== null && $afterId > 0) {
            $query->where('id', '>', $afterId)->orderBy('id');
        } else {
            $query->orderByDesc('id');
        }

        $items = $query->limit($limit)->get();

        $unreadCount = Notifikasi::where('user_id', $user->id)
            ->whereNull('dibaca_at')
            ->count();

        $latestId = Notifikasi::where('user_id', $user->id)->max('id');

        return [
            'items' => $items,
            'unread_count' => $unreadCount,
            'latest_id' => $latestId !== null ? (int) $latestId : null,
        ];
    }

    /**
     * Tandai satu notifikasi milik pengguna sebagai telah dibaca (owner check ketat).
     */
    public function markAsRead(Notifikasi $notifikasi, User $user): Notifikasi
    {
        if ((int) $notifikasi->user_id !== (int) $user->id) {
            throw new AuthorizationException('Anda tidak berhak mengakses notifikasi milik pengguna lain.');
        }

        if ($notifikasi->dibaca_at === null) {
            $notifikasi->update(['dibaca_at' => now()]);
        }

        return $notifikasi->fresh();
    }

    /**
     * Tandai seluruh notifikasi belum dibaca milik pengguna sebagai telah dibaca.
     */
    public function markAllAsRead(User $user): int
    {
        return Notifikasi::where('user_id', $user->id)
            ->whereNull('dibaca_at')
            ->update(['dibaca_at' => now()]);
    }
}
