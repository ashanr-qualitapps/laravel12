<?php declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Events\NotificationSent;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class NotificationController
{
    /**
     * Send a notification to a specific user via WebSocket
     */
    public function send(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:1000'],
            'type' => ['nullable', 'string', 'in:info,success,warning,error'],
            'data' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $validator->validated();

        // Save notification to database
        $notification = Notification::create([
            'user_id' => $validated['user_id'],
            'title' => $validated['title'],
            'message' => $validated['message'],
            'type' => $validated['type'] ?? 'info',
            'data' => $validated['data'] ?? null,
        ]);

        \Log::info('📢 Broadcasting notification event', [
            'user_id' => $validated['user_id'],
            'notification_id' => $notification->id,
            'channel' => "user.{$validated['user_id']}",
            'event' => 'NotificationSent',
        ]);

        // Broadcast the notification event via WebSocket
        event(new NotificationSent(
            userId: $validated['user_id'],
            title: $validated['title'],
            message: $validated['message'],
            type: $validated['type'] ?? 'info',
            id: (string) $notification->id,
            data: $validated['data'] ?? null
        ));

        \Log::info('✅ Notification event dispatched');

        return response()->json([
            'success' => true,
            'message' => 'Notification sent successfully',
            'data' => [
                'id' => $notification->id,
                'user_id' => $notification->user_id,
                'title' => $notification->title,
                'message' => $notification->message,
                'type' => $notification->type,
                'created_at' => $notification->created_at->toISOString(),
            ],
        ], Response::HTTP_OK);
    }

    /**
     * Get all notifications for a user
     */
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'unread_only' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $userId = $request->input('user_id');
        $perPage = $request->input('per_page', 15);
        $unreadOnly = $request->boolean('unread_only', false);

        $query = Notification::forUser($userId)->latest();

        if ($unreadOnly) {
            $query->unread();
        }

        $notifications = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Notifications retrieved successfully',
            'data' => $notifications->items(),
            'pagination' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
        ], Response::HTTP_OK);
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $notification = Notification::find($id);

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found',
                'errors' => [],
            ], Response::HTTP_NOT_FOUND);
        }

        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read',
            'data' => [
                'id' => $notification->id,
                'is_read' => $notification->is_read,
                'read_at' => $notification->read_at?->toISOString(),
            ],
        ], Response::HTTP_OK);
    }

    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $userId = $request->input('user_id');

        $updated = Notification::forUser($userId)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read',
            'data' => [
                'updated_count' => $updated,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * Get unread notification count
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $userId = $request->input('user_id');
        $count = Notification::forUser($userId)->unread()->count();

        return response()->json([
            'success' => true,
            'message' => 'Unread count retrieved',
            'data' => [
                'count' => $count,
            ],
        ], Response::HTTP_OK);
    }
}
