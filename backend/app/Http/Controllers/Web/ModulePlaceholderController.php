<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModulePlaceholderController extends Controller
{
    /**
     * Halaman penanda bersih untuk modul yang dijadwalkan pada Wave 3 / Wave 4
     * agar tautan navigasi sidebar dan pemeriksaan RBAC berjalan tanpa 404/500.
     */
    public function show(Request $request, string $judul, string $gelombang, string $deskripsi): View
    {
        return view('admin.module-placeholder', [
            'judul' => $judul,
            'gelombang' => $gelombang,
            'deskripsi' => $deskripsi,
            'kodeCetak' => trim((string) $request->query('kode', '')),
        ]);
    }
}
