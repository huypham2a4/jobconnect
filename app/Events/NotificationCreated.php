<?php

namespace App\Events;

use App\Models\UserNotification;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Đẩy thông báo mới tới đúng người nhận qua WebSocket (Laravel Reverb) để chuông cập nhật ngay, không cần tải lại trang.
 * Kênh riêng tư: chỉ chủ tài khoản mới nghe được (xem routes/channels.php).
 */
class NotificationCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public UserNotification $notification) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('App.Models.User.'.$this->notification->user_id)];
    }

    public function broadcastAs(): string
    {
        return 'notification.created';
    }

    /**
     * @return array{id: int, title: string, message: string, icon: string, has_link: bool, read_url: string, unread_count: int}
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->notification->id,
            'title' => $this->notification->title,
            'message' => Str::limit($this->notification->message, 75),
            'icon' => $this->notification->icon,
            'has_link' => (bool) $this->notification->link,
            // Đường dẫn tương đối: người nhận có thể mở web bằng địa chỉ khác với người gửi.
            'read_url' => route('notifications.read', $this->notification->id, false),
            'unread_count' => UserNotification::where('user_id', $this->notification->user_id)->unread()->count(),
        ];
    }
}
