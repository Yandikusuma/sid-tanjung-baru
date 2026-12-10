<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\UpdatePasswordRequest;
use App\Http\Requests\Web\UpdateProfileRequest;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function edit(Request $request): View
    {
        return view('admin.profil', [
            'user' => $request->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'nama' => trim($request->string('nama')->toString()),
            'no_hp' => $request->filled('no_hp') ? trim($request->string('no_hp')->toString()) : null,
        ]);

        $this->auditLogService->record(
            userId: $user->id,
            aktivitas: 'profil.diperbarui',
            modul: 'profil',
            referensiId: $user->id,
            ipAddress: $request->ip(),
            deskripsi: sprintf('%s memperbarui informasi profil akun.', $user->nama),
        );

        return redirect()
            ->route('admin.profil.edit')
            ->with('toast_success', 'Informasi profil akun berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'password' => $request->string('password')->toString(),
        ]);

        $this->auditLogService->record(
            userId: $user->id,
            aktivitas: 'profil.ubah_password',
            modul: 'profil',
            referensiId: $user->id,
            ipAddress: $request->ip(),
            deskripsi: sprintf('%s mengubah kata sandi akun.', $user->nama),
        );

        return redirect()
            ->route('admin.profil.edit')
            ->with('toast_success', 'Kata sandi akun berhasil diperbarui.');
    }
}
