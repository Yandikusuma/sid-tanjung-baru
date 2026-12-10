<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\QrVerificationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifikasiPublikController extends Controller
{
    public function __construct(
        private readonly QrVerificationService $qrVerificationService,
    ) {}

    public function index(Request $request): View
    {
        $kode = trim((string) $request->query('kode', ''));
        $result = null;

        if ($kode !== '') {
            $result = $this->qrVerificationService->verifyDocument($kode);
        }

        return view('public.verifikasi', [
            'kode' => $kode,
            'result' => $result,
        ]);
    }
}
