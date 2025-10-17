<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function index(Request $request)
    {
        $query = Notification::forUser(auth()->id())
            ->orderBy('created_at', 'desc');

        // Filter by type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter by priority
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        // Filter by read status
        if ($request->filled('status')) {
            if ($request->status === 'unread') {
                $query->unread();
            } elseif ($request->status === 'read') {
                $query->where('is_read', true);
            }
        }

        $notifications = $query->paginate(20);
        $types = Notification::getTypes();
        $priorities = Notification::getPriorities();

        return view('notifications.index', compact('notifications', 'types', 'priorities'));
    }

    public function show(Notification $notification)
    {
        // Ensure user can only view their own notifications
        if ($notification->user_id !== auth()->id()) {
            abort(403);
        }

        // Mark as read when viewed
        if (!$notification->is_read) {
            $notification->markAsRead();
        }

        return view('notifications.show', compact('notification'));
    }

    public function markAsRead(Notification $notification)
    {
        // Ensure user can only mark their own notifications
        if ($notification->user_id !== auth()->id()) {
            abort(403);
        }

        $notification->markAsRead();

        return response()->json(['success' => true]);
    }

    public function markAllAsRead()
    {
        $this->notificationService->markAllAsReadForUser(auth()->user());

        return response()->json(['success' => true]);
    }

    public function getUnread()
    {
        $notifications = $this->notificationService->getUnreadNotificationsForUser(auth()->user());

        return response()->json([
            'notifications' => $notifications->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'title' => $notification->title,
                    'message' => $notification->message,
                    'priority' => $notification->priority,
                    'created_at' => $notification->created_at->diffForHumans(),
                    'url' => route('notifications.show', $notification)
                ];
            }),
            'count' => $notifications->count()
        ]);
    }

    public function destroy(Notification $notification)
    {
        // Ensure user can only delete their own notifications
        if ($notification->user_id !== auth()->id()) {
            abort(403);
        }

        $notification->delete();

        return redirect()->back()->with('success', 'Notification deleted successfully.');
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:mark_read,delete',
            'notification_ids' => 'required|array',
            'notification_ids.*' => 'exists:notifications,id'
        ]);

        $notifications = Notification::whereIn('id', $request->notification_ids)
            ->forUser(auth()->id())
            ->get();

        switch ($request->action) {
            case 'mark_read':
                $notifications->each(function ($notification) {
                    $notification->markAsRead();
                });
                $message = 'Notifications marked as read.';
                break;

            case 'delete':
                $notifications->each(function ($notification) {
                    $notification->delete();
                });
                $message = 'Notifications deleted.';
                break;
        }

        return redirect()->back()->with('success', $message);
    }

    public function settings()
    {
        $user = auth()->user();
        
        return view('notifications.settings', compact('user'));
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'email_notifications' => 'boolean',
            'low_stock_alerts' => 'boolean',
            'order_notifications' => 'boolean',
            'sale_notifications' => 'boolean'
        ]);

        $user = auth()->user();
        
        // Store notification preferences in user meta or settings table
        $preferences = [
            'email_notifications' => $request->boolean('email_notifications'),
            'low_stock_alerts' => $request->boolean('low_stock_alerts'),
            'order_notifications' => $request->boolean('order_notifications'),
            'sale_notifications' => $request->boolean('sale_notifications')
        ];

        // For now, we'll store in a JSON column or create a separate preferences table
        // This is a simplified implementation
        $user->update(['notification_preferences' => $preferences]);

        return redirect()->back()->with('success', 'Notification settings updated successfully.');
    }
}