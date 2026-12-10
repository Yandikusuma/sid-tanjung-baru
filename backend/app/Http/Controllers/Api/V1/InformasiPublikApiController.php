<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\InformasiPublikResource;
use App\Models\InformasiPublik;
use App\Models\ProfilDesa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InformasiPublikApiController extends Controller
{
    use ApiResponse;

    public function profilDesa(): JsonResponse
    {
        $profil = ProfilDesa::first();

        if (! $profil) {
            return $this->errorResponse('Profil resmi desa belum tersedia.', 404);
        }

        return $this->successResponse([
            'id' => $profil->id,
            'nama_desa' => $profil->nama_desa,
            'kode_desa' => $profil->kode_desa,
            'kecamatan' => $profil->kecamatan,
            'kabupaten' => $profil->kabupaten,
            'provinsi' => $profil->provinsi,
            'kode_pos' => $profil->kode_pos,
            'alamat_kantor' => $profil->alamat_kantor,
            'telepon' => $profil->telepon,
            'email' => $profil->email,
            'jam_pelayanan' => $profil->jam_pelayanan,
            'nama_kepala_desa' => $profil->nama_kepala_desa,
            'nip_kepala_desa' => $profil->nip_kepala_desa,
            'visi' => $profil->visi,
            'misi' => $profil->misi,
            'sejarah' => $profil->sejarah,
            'luas_wilayah' => $profil->luas_wilayah,
            'batas_wilayah' => $profil->batas_wilayah ?? [],
            'updated_at' => $profil->updated_at?->toIso8601String(),
        ], 'Profil resmi Desa Tanjung Baru berhasil diambil.');
    }

    public function index(Request $request): JsonResponse
    {
        $jenis = trim((string) ($request->query('jenis') ?? $request->query('kategori') ?? ''));
        $search = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));
        $perPage = max(1, min(50, (int) $request->query('per_page', 10)));

        $query = InformasiPublik::with('penulis')
            ->where('status', 'terbit')
            ->latest('published_at')
            ->latest('created_at');

        if (in_array($jenis, ['berita', 'pengumuman', 'kegiatan', 'agenda', 'layanan'], true)) {
            $query->where('kategori', $jenis);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhere('ringkasan', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage);

        return $this->paginatedResponse(
            $paginator,
            InformasiPublikResource::collection($paginator->getCollection()),
            'Daftar informasi publik berhasil diambil.'
        );
    }

    public function show(string $slug): JsonResponse
    {
        $item = InformasiPublik::with('penulis')
            ->where('slug', $slug)
            ->where('status', 'terbit')
            ->first();

        if (! $item) {
            return $this->errorResponse('Informasi publik tidak ditemukan atau belum dipublikasikan.', 404);
        }

        return $this->successResponse(
            new InformasiPublikResource($item),
            'Detail informasi publik berhasil diambil.'
        );
    }
}
