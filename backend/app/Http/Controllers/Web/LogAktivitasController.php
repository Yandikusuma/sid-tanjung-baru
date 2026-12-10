<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogAktivitasController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $modul = trim((string) $request->query('modul', ''));
        $userId = $request->filled('user_id') ? (int) $request->query('user_id') : null;

        $modulList = LogAktivitas::query()
            ->select('entitas')
            ->distinct()
            ->orderBy('entitas')
            ->pluck('entitas')
            ->all();

        $aktorList = User::orderBy('nama')->get(['id', 'nama', 'role']);

        $query = LogAktivitas::with('user')
            ->latest('created_at')
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('aksi', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        if ($modul !== '') {
            $query->where('entitas', $modul);
        }

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $logs = $query->paginate(15)->withQueryString();

        return view('admin.log-aktivitas.index', [
            'search' => $search,
            'modul' => $modul,
            'userId' => $userId,
            'modulList' => $modulList,
            'aktorList' => $aktorList,
            'logs' => $logs,
        ]);
    }
}
