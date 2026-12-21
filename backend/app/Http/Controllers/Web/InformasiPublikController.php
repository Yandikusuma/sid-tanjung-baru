<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\InformasiPublikRequest;
use App\Http\Requests\Web\ProfilDesaRequest;
use App\Models\InformasiPublik;
use App\Models\ProfilDesa;
use App\Models\User;
use App\Services\InformasiPublikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InformasiPublikController extends Controller
{
    public function __construct(
        private readonly InformasiPublikService $informasiService,
    ) {}

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['konten', 'profil'], true)
            ? (string) $request->query('tab')
            : 'konten';

        $search = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $status = trim((string) $request->query('status', ''));

        $kpi = [
            'total' => InformasiPublik::count(),
            'terbit' => InformasiPublik::where('status', 'terbit')->count(),
            'draft' => InformasiPublik::where('status', 'draft')->count(),
        ];

        $query = InformasiPublik::with('penulis')
            ->latest('published_at')
            ->latest('created_at');

        if ($search !== '' && $tab === 'konten') {
            $query->where(function ($q) use ($search): void {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhere('ringkasan', 'like', "%{$search}%");
            });
        }

        if ($kategori !== '' && $tab === 'konten') {
            $query->where('kategori', $kategori);
        }

        if (in_array($status, ['draft', 'terbit', 'arsip'], true) && $tab === 'konten') {
            $query->where('status', $status);
        }

        $informasiList = $query->paginate(10)->withQueryString();
        $profilDesa = ProfilDesa::with('pengubah')->first();

        return view('admin.informasi.index', [
            'tab' => $tab,
            'search' => $search,
            'kategori' => $kategori,
            'status' => $status,
            'kpi' => $kpi,
            'informasiList' => $informasiList,
            'profilDesa' => $profilDesa,
            'isStaf' => $request->user()?->role === User::ROLE_STAF_DESA,
        ]);
    }

    public function create(): View
    {
        return view('admin.informasi.form', [
            'informasi' => new InformasiPublik(['kategori' => 'berita', 'status' => 'terbit']),
            'isEdit' => false,
        ]);
    }

    public function show(Request $request, InformasiPublik $informasi): View
    {
        $informasi->load('penulis');

        return view('admin.informasi.show', [
            'informasi' => $informasi,
            'isStaf' => $request->user()?->role === User::ROLE_STAF_DESA,
        ]);
    }

    public function store(InformasiPublikRequest $request): RedirectResponse
    {
        $this->informasiService->create(
            data: $request->validated(),
            staf: $request->user(),
            gambar: $request->file('gambar'),
            ip: $request->ip(),
        );

        return redirect()
            ->route('admin.informasi.index')
            ->with('toast_success', 'Konten informasi publik berhasil disimpan.');
    }

    public function edit(InformasiPublik $informasi): View
    {
        return view('admin.informasi.form', [
            'informasi' => $informasi,
            'isEdit' => true,
        ]);
    }

    public function update(InformasiPublikRequest $request, InformasiPublik $informasi): RedirectResponse
    {
        $this->informasiService->update(
            info: $informasi,
            data: $request->validated(),
            staf: $request->user(),
            gambar: $request->file('gambar'),
            hapusGambar: $request->boolean('hapus_gambar'),
            ip: $request->ip(),
        );

        return redirect()
            ->route('admin.informasi.index')
            ->with('toast_success', 'Konten informasi publik berhasil diperbarui.');
    }

    public function destroy(Request $request, InformasiPublik $informasi): RedirectResponse
    {
        $this->informasiService->delete($informasi, $request->user(), $request->ip());

        return redirect()
            ->route('admin.informasi.index')
            ->with('toast_success', 'Konten informasi publik berhasil dihapus.');
    }

    public function updateProfil(ProfilDesaRequest $request): RedirectResponse
    {
        $this->informasiService->updateProfilDesa(
            data: $request->validated(),
            staf: $request->user(),
            ip: $request->ip(),
        );

        return redirect()
            ->route('admin.informasi.index', ['tab' => 'profil'])
            ->with('toast_success', 'Profil Resmi Desa Tanjung Baru berhasil diperbarui.');
    }

    public function streamCover(Request $request, InformasiPublik $informasi): StreamedResponse
    {
        $isPublished = $informasi->status === 'terbit';

        if (! $isPublished) {
            $user = $request->user();
            if (! $user || ! in_array($user->role, [User::ROLE_STAF_DESA, User::ROLE_KEPALA_DESA], true)) {
                abort(404, 'Gambar sampul informasi publik tidak ditemukan.');
            }
        }

        if (empty($informasi->gambar_path) || ! Storage::disk('public')->exists($informasi->gambar_path)) {
            abort(404, 'Gambar sampul informasi publik tidak ditemukan.');
        }

        return Storage::disk('public')->response($informasi->gambar_path, basename($informasi->gambar_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $isPublished ? 'public, max-age=3600' : 'private, no-store',
        ]);
    }
}
