<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\NotifikasiResource;
use App\Models\Notifikasi;
use App\Services\NotifikasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly NotifikasiService $notifikasiService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $afterId = $request->filled('after_id') ? (int) $request->query('after_id') : null;
        $limit = (int) $request->query('limit', 30);

        $result = $this->notifikasiService->listForUser($request->user(), $afterId, $limit);

        return $this->successResponse([
            'items' => NotifikasiResource::collection($result['items']),
            'unread_count' => $result['unread_count'],
            'latest_id' => $result['latest_id'],
        ], 'Daftar notifikasi berhasil diambil.');
    }

    public function markRead(Request $request, Notifikasi $notifikasi): JsonResponse
    {
        $updated = $this->notifikasiService->markAsRead($notifikasi, $request->user());

        return $this->successResponse(
            new NotifikasiResource($updated),
            'Notifikasi ditandai telah dibaca.'
        );
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $count = $this->notifikasiService->markAllAsRead($request->user());

        return $this->successResponse([
            'updated_count' => $count,
        ], 'Seluruh notifikasi telah ditandai dibaca.');
    }
}
