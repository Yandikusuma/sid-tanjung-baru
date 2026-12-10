<?php

namespace App\Services;

use App\Models\InformasiPublik;
use App\Models\ProfilDesa;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InformasiPublikService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Perbarui data Profil Resmi Desa Tanjung Baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProfilDesa(array $data, User $staf, ?string $ip = null): ProfilDesa
    {
        return DB::transaction(function () use ($data, $staf, $ip): ProfilDesa {
            $profil = ProfilDesa::first();

            $payload = [
                'nama_desa' => trim((string) $data['nama_desa']),
                'kode_desa' => isset($data['kode_desa']) ? trim((string) $data['kode_desa']) : null,
                'kecamatan' => trim((string) $data['kecamatan']),
                'kabupaten' => trim((string) $data['kabupaten']),
                'provinsi' => trim((string) $data['provinsi']),
                'kode_pos' => isset($data['kode_pos']) ? trim((string) $data['kode_pos']) : null,
                'alamat_kantor' => trim((string) $data['alamat_kantor']),
                'telepon' => isset($data['telepon']) ? trim((string) $data['telepon']) : null,
                'email' => isset($data['email']) ? trim((string) $data['email']) : null,
                'jam_pelayanan' => isset($data['jam_pelayanan']) ? trim((string) $data['jam_pelayanan']) : null,
                'nama_kepala_desa' => trim((string) $data['nama_kepala_desa']),
                'nip_kepala_desa' => isset($data['nip_kepala_desa']) && trim((string) $data['nip_kepala_desa']) !== ''
                    ? trim((string) $data['nip_kepala_desa'])
                    : null,
                'visi' => $data['visi'] ?? null,
                'misi' => $data['misi'] ?? null,
                'sejarah' => $data['sejarah'] ?? null,
                'luas_wilayah' => isset($data['luas_wilayah']) ? trim((string) $data['luas_wilayah']) : null,
                'batas_wilayah' => [
                    'utara' => trim((string) ($data['batas_utara'] ?? '')),
                    'selatan' => trim((string) ($data['batas_selatan'] ?? '')),
                    'timur' => trim((string) ($data['batas_timur'] ?? '')),
                    'barat' => trim((string) ($data['batas_barat'] ?? '')),
                ],
                'updated_by' => $staf->id,
                'updated_at' => now(),
            ];

            if ($profil) {
                $profil->update($payload);
            } else {
                $profil = ProfilDesa::create($payload);
            }

            $this->auditLogService->record(
                userId: $staf->id,
                aktivitas: 'profil_desa.diperbarui',
                modul: 'profil_desa',
                referensiId: $profil->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s memperbarui Profil Resmi %s.', $staf->nama, $profil->nama_desa),
            );

            return $profil->fresh('pengubah');
        });
    }

    /**
     * Buat konten informasi publik baru (berita, pengumuman, kegiatan).
     *
     * @param  array<string, mixed>  $data
     */
    public function create(
        array $data,
        User $staf,
        ?UploadedFile $gambar = null,
        ?string $ip = null,
    ): InformasiPublik {
        return DB::transaction(function () use ($data, $staf, $gambar, $ip): InformasiPublik {
            $judul = trim((string) $data['judul']);
            $status = (string) ($data['status'] ?? 'draft');
            $slug = $this->generateUniqueSlug($judul);
            $gambarPath = $gambar ? $this->storeCoverImage($gambar) : null;

            $info = InformasiPublik::create([
                'judul' => $judul,
                'slug' => $slug,
                'kategori' => (string) $data['kategori'],
                'ringkasan' => isset($data['ringkasan']) && trim((string) $data['ringkasan']) !== ''
                    ? trim((string) $data['ringkasan'])
                    : Str::limit(strip_tags((string) $data['konten']), 180),
                'konten' => (string) $data['konten'],
                'gambar_path' => $gambarPath,
                'status' => $status,
                'tanggal_kegiatan' => $data['tanggal_kegiatan'] ?? null,
                'published_at' => $status === 'terbit' ? now() : null,
                'penulis_id' => $staf->id,
            ]);

            $this->auditLogService->record(
                userId: $staf->id,
                aktivitas: 'informasi_publik.ditambahkan',
                modul: 'informasi_publik',
                referensiId: $info->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s membuat informasi publik "%s" (%s).', $staf->nama, $info->judul, $info->status),
            );

            return $info->fresh('penulis');
        });
    }

    /**
     * Perbarui konten informasi publik dan kelola gambar sampul secara bersih.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(
        InformasiPublik $info,
        array $data,
        User $staf,
        ?UploadedFile $gambar = null,
        bool $hapusGambar = false,
        ?string $ip = null,
    ): InformasiPublik {
        return DB::transaction(function () use ($info, $data, $staf, $gambar, $hapusGambar, $ip): InformasiPublik {
            $judul = trim((string) $data['judul']);
            $status = (string) ($data['status'] ?? $info->status);

            $slug = $judul !== $info->judul
                ? $this->generateUniqueSlug($judul, $info->id)
                : $info->slug;

            $gambarPath = $info->gambar_path;
            if ($gambar !== null) {
                $this->deleteCoverImage($gambarPath);
                $gambarPath = $this->storeCoverImage($gambar);
            } elseif ($hapusGambar) {
                $this->deleteCoverImage($gambarPath);
                $gambarPath = null;
            }

            $publishedAt = $info->published_at;
            if ($status === 'terbit' && $publishedAt === null) {
                $publishedAt = now();
            } elseif ($status !== 'terbit') {
                $publishedAt = null;
            }

            $info->update([
                'judul' => $judul,
                'slug' => $slug,
                'kategori' => (string) $data['kategori'],
                'ringkasan' => isset($data['ringkasan']) && trim((string) $data['ringkasan']) !== ''
                    ? trim((string) $data['ringkasan'])
                    : Str::limit(strip_tags((string) $data['konten']), 180),
                'konten' => (string) $data['konten'],
                'gambar_path' => $gambarPath,
                'status' => $status,
                'tanggal_kegiatan' => $data['tanggal_kegiatan'] ?? null,
                'published_at' => $publishedAt,
            ]);

            $this->auditLogService->record(
                userId: $staf->id,
                aktivitas: 'informasi_publik.diperbarui',
                modul: 'informasi_publik',
                referensiId: $info->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s memperbarui informasi publik "%s" (%s).', $staf->nama, $info->judul, $info->status),
            );

            return $info->fresh('penulis');
        });
    }

    /**
     * Hapus konten informasi publik beserta gambar sampulnya.
     */
    public function delete(InformasiPublik $info, User $staf, ?string $ip = null): void
    {
        DB::transaction(function () use ($info, $staf, $ip): void {
            $id = $info->id;
            $judul = $info->judul;
            $gambarPath = $info->gambar_path;

            $info->delete();
            $this->deleteCoverImage($gambarPath);

            $this->auditLogService->record(
                userId: $staf->id,
                aktivitas: 'informasi_publik.dihapus',
                modul: 'informasi_publik',
                referensiId: $id,
                ipAddress: $ip,
                deskripsi: sprintf('%s menghapus informasi publik "%s".', $staf->nama, $judul),
            );
        });
    }

    private function generateUniqueSlug(string $judul, ?int $ignoreId = null): string
    {
        $base = Str::slug($judul) ?: 'informasi-desa';
        $base = Str::limit($base, 190, '');
        $candidate = $base;
        $counter = 2;

        while (
            InformasiPublik::where('slug', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $base.'-'.$counter;
            $counter++;
        }

        return $candidate;
    }

    private function storeCoverImage(UploadedFile $file): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;
        Storage::disk('public')->putFileAs('informasi_publik', $file, $filename);

        return 'informasi_publik/'.$filename;
    }

    private function deleteCoverImage(?string $path): void
    {
        if (! empty($path) && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
