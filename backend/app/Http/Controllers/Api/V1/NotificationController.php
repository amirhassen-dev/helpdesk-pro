<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $unreadCount = Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();

        $paginator = Notification::where('user_id', $userId)
            ->with('ticket:id,ticket_number,title,status')
            ->latest('id')
            ->paginate(15);

        return $this->successResponse([
            'unread_count' => $unreadCount,
            'items' => NotificationResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ], 'Notifications retrieved successfully.');
    }

    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $notification = Notification::with('ticket:id,ticket_number,title,status')->findOrFail($id);

        if ((int) $notification->user_id !== (int) $request->user()->id) {
            return $this->errorResponse('Forbidden. You cannot access this notification.', 403);
        }

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        return $this->successResponse(
            new NotificationResource($notification),
            'Notification marked as read.'
        );
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return $this->successResponse([
            'unread_count' => 0,
        ], 'All notifications marked as read.');
    }
}
