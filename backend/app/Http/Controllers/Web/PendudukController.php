<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\PendudukRequest;
use App\Models\Masyarakat;
use App\Models\User;
use App\Services\PendudukService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PendudukController extends Controller
{
    public function __construct(
        private readonly PendudukService $pendudukService,
    ) {}

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['penduduk', 'verifikasi'], true)
            ? (string) $request->query('tab')
            : 'penduduk';

        $search = trim((string) $request->query('q', ''));
        $dusun = trim((string) $request->query('dusun', ''));

        $kpi = [
            'total_penduduk' => Masyarakat::count(),
            'warga_aktif' => User::where('role', User::ROLE_MASYARAKAT)
                ->where('status_akun', User::STATUS_AKTIF)
                ->count(),
            'akun_menunggu' => User::where('role', User::ROLE_MASYARAKAT)
                ->where('status_akun', User::STATUS_MENUNGGU)
                ->count(),
        ];

        $dusunList = Masyarakat::query()
            ->select('dusun')
            ->distinct()
            ->orderBy('dusun')
            ->pluck('dusun')
            ->all();

        $pendudukQuery = Masyarakat::with('user')
            ->withCount('pengajuanSurat')
            ->orderBy('nama_lengkap');

        if ($search !== '' && $tab === 'penduduk') {
            $pendudukQuery->where(function ($q) use ($search): void {
                $q->where('nik', 'like', "%{$search}%")
                    ->orWhere('no_kk', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%");
            });
        }

        if ($dusun !== '' && $tab === 'penduduk') {
            $pendudukQuery->where('dusun', $dusun);
        }

        $pendudukList = $pendudukQuery->paginate(10, ['*'], 'page_penduduk')->withQueryString();

        $akunQuery = User::with('masyarakat')
            ->where('role', User::ROLE_MASYARAKAT)
            ->orderByRaw("CASE WHEN status_akun = 'menunggu' THEN 0 WHEN status_akun = 'aktif' THEN 1 ELSE 2 END")
            ->latest('created_at');

        if ($search !== '' && $tab === 'verifikasi') {
            $akunQuery->where(function ($q) use ($search): void {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        $akunWarga = $akunQuery->paginate(10, ['*'], 'page_akun')->withQueryString();

        $niksToCheck = $akunWarga->getCollection()
            ->pluck('nik')
            ->filter()
            ->unique()
            ->values();

        $matchedPendudukByNik = Masyarakat::whereIn('nik', $niksToCheck)
            ->get()
            ->keyBy('nik');

        return view('admin.penduduk.index', [
            'tab' => $tab,
            'search' => $search,
            'dusun' => $dusun,
            'dusunList' => $dusunList,
            'kpi' => $kpi,
            'pendudukList' => $pendudukList,
            'akunWarga' => $akunWarga,
            'matchedPendudukByNik' => $matchedPendudukByNik,
            'isStaf' => $request->user()?->role === User::ROLE_STAF_DESA,
        ]);
    }

    public function create(): View
    {
        return view('admin.penduduk.form', [
            'penduduk' => new Masyarakat([
                'kel_desa' => 'Tanjung Baru',
                'kewarganegaraan' => 'WNI',
                'status_penduduk' => 'aktif',
                'agama' => 'Islam',
            ]),
            'isEdit' => false,
        ]);
    }

    public function show(Request $request, Masyarakat $penduduk): View
    {
        $penduduk->load(['user.verifikator'])
            ->loadCount('pengajuanSurat');

        $riwayatSurat = $penduduk->pengajuanSurat()
            ->with('jenisSurat')
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('admin.penduduk.show', [
            'penduduk' => $penduduk,
            'riwayatSurat' => $riwayatSurat,
            'isStaf' => $request->user()?->role === User::ROLE_STAF_DESA,
        ]);
    }

    public function store(PendudukRequest $request): RedirectResponse
    {
        $this->pendudukService->create(
            data: $request->validated(),
            actor: $request->user(),
            ip: $request->ip(),
        );

        return redirect()
            ->route('admin.penduduk.index')
            ->with('toast_success', 'Data penduduk baru berhasil ditambahkan.');
    }

    public function edit(Masyarakat $penduduk): View
    {
        return view('admin.penduduk.form', [
            'penduduk' => $penduduk,
            'isEdit' => true,
        ]);
    }

    public function update(PendudukRequest $request, Masyarakat $penduduk): RedirectResponse
    {
        $this->pendudukService->update(
            masyarakat: $penduduk,
            data: $request->validated(),
            actor: $request->user(),
            ip: $request->ip(),
        );

        return redirect()
            ->route('admin.penduduk.index')
            ->with('toast_success', 'Data penduduk berhasil diperbarui.');
    }

    public function destroy(Request $request, Masyarakat $penduduk): RedirectResponse
    {
        try {
            $this->pendudukService->delete($penduduk, $request->user(), $request->ip());
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.penduduk.index')
                ->with('toast_error', $e->getMessage());
        }

        return redirect()
            ->route('admin.penduduk.index')
            ->with('toast_success', 'Data penduduk berhasil dihapus.');
    }

    public function activateAccount(Request $request, User $user): RedirectResponse
    {
        try {
            $masyarakatId = $request->filled('masyarakat_id')
                ? (int) $request->input('masyarakat_id')
                : ($request->filled('penduduk_id') ? (int) $request->input('penduduk_id') : null);
            $this->pendudukService->activateCitizenAccount($user, $request->user(), $request->ip(), $masyarakatId);
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.penduduk.index', ['tab' => 'verifikasi'])
                ->with('toast_error', $e->getMessage());
        }

        return redirect()
            ->route('admin.penduduk.index', ['tab' => 'verifikasi'])
            ->with('toast_success', 'Akun warga '.$user->nama.' berhasil diverifikasi dan diaktifkan.');
    }

    public function deactivateAccount(Request $request, User $user): RedirectResponse
    {
        try {
            $this->pendudukService->deactivateCitizenAccount($user, $request->user(), $request->ip());
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.penduduk.index', ['tab' => 'verifikasi'])
                ->with('toast_error', $e->getMessage());
        }

        return redirect()
            ->route('admin.penduduk.index', ['tab' => 'verifikasi'])
            ->with('toast_success', 'Akun warga '.$user->nama.' telah dinonaktifkan.');
    }
}
