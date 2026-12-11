<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\DisposisiPengaduanRequest;
use App\Http\Requests\Web\TanggapanPengaduanRequest;
use App\Models\Pengaduan;
use App\Models\TanggapanPengaduan;
use App\Models\User;
use App\Services\PengaduanService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengaduanController extends Controller
{
    public function __construct(
        private readonly PengaduanService $pengaduanService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $status = trim((string) $request->query('status', ''));

        $kpi = [
            'baru' => Pengaduan::where('status', Pengaduan::STATUS_BARU)->count(),
            'didisposisikan' => Pengaduan::where('status', Pengaduan::STATUS_DIDISPOSISIKAN)->count(),
            'diproses' => Pengaduan::where('status', Pengaduan::STATUS_DIPROSES)->count(),
            'selesai' => Pengaduan::where('status', Pengaduan::STATUS_SELESAI)->count(),
        ];

        $kategoriList = Pengaduan::query()
            ->select('kategori')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori')
            ->all();

        $query = Pengaduan::with(['pelapor', 'petugasDitugaskan'])
            ->orderByRaw("CASE WHEN status = 'baru' THEN 0 WHEN status = 'didisposisikan' THEN 1 WHEN status = 'diproses' THEN 2 ELSE 3 END")
            ->latest('updated_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('kode_pengaduan', 'like', "%{$search}%")
                    ->orWhere('judul', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%")
                    ->orWhereHas('pelapor', fn ($u) => $u->where('nama', 'like', "%{$search}%"));
            });
        }

        if ($kategori !== '') {
            $query->where('kategori', $kategori);
        }

        if (in_array($status, [
            Pengaduan::STATUS_BARU,
            Pengaduan::STATUS_DIDISPOSISIKAN,
            Pengaduan::STATUS_DIPROSES,
            Pengaduan::STATUS_SELESAI,
            Pengaduan::STATUS_DITOLAK,
        ], true)) {
            $query->where('status', $status);
        }

        $pengaduanList = $query->paginate(10)->withQueryString();

        return view('admin.pengaduan.index', [
            'kpi' => $kpi,
            'search' => $search,
            'kategori' => $kategori,
            'status' => $status,
            'kategoriList' => $kategoriList,
            'pengaduanList' => $pengaduanList,
        ]);
    }

    public function show(Request $request, Pengaduan $pengaduan): View
    {
        $pengaduan->load([
            'pelapor',
            'petugasDitugaskan',
            'pendisposisi',
            'tanggapan' => fn ($q) => $q->with('user')->orderBy('created_at')->orderBy('id'),
        ]);

        $rtKadusList = User::where('role', User::ROLE_RT_KADUS)
            ->where('status_akun', User::STATUS_AKTIF)
            ->orderBy('wilayah_dusun')
            ->orderBy('nama')
            ->get();

        $latestProofTanggapan = $pengaduan->tanggapan
            ->filter(fn (TanggapanPengaduan $t) => ! empty($t->foto_penyelesaian_path))
            ->last();

        return view('admin.pengaduan.show', [
            'pengaduan' => $pengaduan,
            'rtKadusList' => $rtKadusList,
            'latestProofTanggapan' => $latestProofTanggapan,
            'canManage' => in_array($request->user()?->role, [User::ROLE_STAF_DESA, User::ROLE_KEPALA_DESA], true),
        ]);
    }

    public function dispose(DisposisiPengaduanRequest $request, Pengaduan $pengaduan): RedirectResponse
    {
        $validated = $request->validated();
        $rtKadus = User::findOrFail((int) $validated['ditugaskan_ke']);

        try {
            $this->pengaduanService->disposeToRtKadus(
                pengaduan: $pengaduan,
                staf: $request->user(),
                rtKadus: $rtKadus,
                instruksi: $validated['instruksi'],
                ip: $request->ip(),
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.pengaduan.show', $pengaduan)
                ->with('toast_error', $e->getMessage());
        }

        return redirect()
            ->route('admin.pengaduan.show', $pengaduan)
            ->with('toast_success', 'Pengaduan berhasil didisposisikan kepada '.$rtKadus->nama.'.');
    }

    public function respond(TanggapanPengaduanRequest $request, Pengaduan $pengaduan): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $this->pengaduanService->respondDirectly(
                pengaduan: $pengaduan,
                actor: $request->user(),
                status: $validated['status'],
                isiTanggapan: $validated['pesan'],
                fotoBukti: $request->file('foto_bukti'),
                ip: $request->ip(),
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.pengaduan.show', $pengaduan)
                ->with('toast_error', $e->getMessage());
        }

        return redirect()
            ->route('admin.pengaduan.show', $pengaduan)
            ->with('toast_success', 'Tanggapan dan pembaruan status pengaduan berhasil disimpan.');
    }

    public function streamInitialPhoto(Pengaduan $pengaduan): StreamedResponse
    {
        if (empty($pengaduan->foto_awal_path) || ! Storage::disk('local')->exists($pengaduan->foto_awal_path)) {
            abort(404, 'Foto bukti awal pengaduan tidak ditemukan.');
        }

        return Storage::disk('local')->response($pengaduan->foto_awal_path, basename($pengaduan->foto_awal_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function streamResponsePhoto(TanggapanPengaduan $tanggapan): StreamedResponse
    {
        if (empty($tanggapan->foto_penyelesaian_path) || ! Storage::disk('local')->exists($tanggapan->foto_penyelesaian_path)) {
            abort(404, 'Foto bukti tindak lanjut pengaduan tidak ditemukan.');
        }

        return Storage::disk('local')->response($tanggapan->foto_penyelesaian_path, basename($tanggapan->foto_penyelesaian_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
