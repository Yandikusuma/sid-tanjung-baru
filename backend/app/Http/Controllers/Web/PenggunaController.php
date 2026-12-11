<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\ManageUserRequest;
use App\Models\User;
use App\Services\UserManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userManagementService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', ''));
        $status = trim((string) $request->query('status', ''));

        $kpi = [
            'total_petugas' => User::whereIn('role', UserManagementService::MANAGED_ROLES)->count(),
            'staf_desa' => User::where('role', User::ROLE_STAF_DESA)->count(),
            'rt_kadus' => User::where('role', User::ROLE_RT_KADUS)->count(),
        ];

        $query = User::whereIn('role', UserManagementService::MANAGED_ROLES)
            ->orderBy('role')
            ->orderBy('nama');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('wilayah_dusun', 'like', "%{$search}%");
            });
        }

        if (in_array($role, UserManagementService::MANAGED_ROLES, true)) {
            $query->where('role', $role);
        }

        if (in_array($status, [User::STATUS_AKTIF, User::STATUS_NONAKTIF], true)) {
            $query->where('status_akun', $status);
        }

        $penggunaList = $query->paginate(10)->withQueryString();

        return view('admin.pengguna.index', [
            'kpi' => $kpi,
            'search' => $search,
            'role' => $role,
            'status' => $status,
            'penggunaList' => $penggunaList,
        ]);
    }

    public function create(): View
    {
        return view('admin.pengguna.form', [
            'pengguna' => new User([
                'role' => User::ROLE_STAF_DESA,
                'status_akun' => User::STATUS_AKTIF,
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(ManageUserRequest $request): RedirectResponse
    {
        try {
            $this->userManagementService->createStaffOrFieldAccount(
                data: $request->validated(),
                actor: $request->user(),
                ip: $request->ip(),
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.pengguna.index')
                ->with('toast_error', $e->getMessage());
        }

        return redirect()
            ->route('admin.pengguna.index')
            ->with('toast_success', 'Akun petugas desa berhasil ditambahkan.');
    }

    public function edit(User $pengguna): View|RedirectResponse
    {
        if ($pengguna->role === User::ROLE_KEPALA_DESA) {
            abort(403, 'Akun Kepala Desa dilindungi dan tidak dapat diubah melalui Manajemen Pengguna.');
        }

        if (! in_array($pengguna->role, UserManagementService::MANAGED_ROLES, true)) {
            return redirect()
                ->route('admin.pengguna.index')
                ->with('toast_error', 'Hanya akun Staf Desa dan RT / Kepala Dusun yang dapat diubah di modul ini.');
        }

        return view('admin.pengguna.form', [
            'pengguna' => $pengguna,
            'isEdit' => true,
        ]);
    }

    public function update(ManageUserRequest $request, User $pengguna): RedirectResponse
    {
        try {
            $this->userManagementService->updateStaffOrFieldAccount(
                target: $pengguna,
                data: $request->validated(),
                actor: $request->user(),
                ip: $request->ip(),
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.pengguna.index')
                ->with('toast_error', $e->getMessage());
        }

        return redirect()
            ->route('admin.pengguna.index')
            ->with('toast_success', 'Data akun petugas berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $pengguna): RedirectResponse
    {
        try {
            $updated = $this->userManagementService->toggleAccountStatus(
                target: $pengguna,
                actor: $request->user(),
                ip: $request->ip(),
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.pengguna.index')
                ->with('toast_error', $e->getMessage());
        }

        $label = $updated->status_akun === User::STATUS_AKTIF ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()
            ->route('admin.pengguna.index')
            ->with('toast_success', 'Akun petugas '.$updated->nama.' berhasil '.$label.'.');
    }
}
