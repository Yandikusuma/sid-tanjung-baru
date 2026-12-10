<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    use ApiResponse;

    public function __invoke(): JsonResponse
    {
        return $this->successResponse([
            'status' => 'ok',
            'app_name' => config('app.name', 'SID Desa Tanjung Baru'),
            'timezone' => config('app.timezone', 'Asia/Jakarta'),
            'server_time' => now()->timezone('Asia/Jakarta')->toIso8601String(),
        ], 'Server SID Desa Tanjung Baru aktif dan siap digunakan.');
    }
}
