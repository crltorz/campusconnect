<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'unread' => ['sometimes', 'in:true,false,1,0'],
            'type' => ['sometimes', 'in:info,warning,success,alert'],
        ]);
        $user = $request->user();
        $query = $user->notifications();

        if (filter_var($validated['unread'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->unread();
        }

        if (isset($validated['type'])) {
            $query->byType($validated['type']);
        }

        return $this->successResponse([
            'unread_count' => $user->notifications()->unread()->count(),
            'notifications' => $query->orderBy('is_read')->orderByDesc('created_at')->get(),
        ], 'Notifications retrieved successfully.');
    }

    public function unread(Request $request): JsonResponse
    {
        return $this->successResponse(
            $request->user()->notifications()->unread()->latest()->get(),
            'Unread notifications retrieved successfully.'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->find($id);

        if ($notification === null) {
            return $this->notFoundResponse('Notification');
        }

        return $this->successResponse($notification, 'Notification retrieved successfully.');
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->find($id);

        if ($notification === null) {
            return $this->notFoundResponse('Notification');
        }

        $notification->markAsRead();

        return $this->successResponse($notification->fresh(), 'Notification marked as read.');
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->notifications()->unread()->update(['is_read' => true, 'read_at' => now()]);

        return $this->successResponse(null, 'Notifications marked as read.');
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->find($id);

        if ($notification === null) {
            return $this->notFoundResponse('Notification');
        }

        $notification->delete();

        return $this->successResponse(null, 'Notification deleted successfully.');
    }
}
