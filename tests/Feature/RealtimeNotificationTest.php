<?php

namespace Tests\Feature;

use App\Events\NotificationCreated;
use App\Models\User;
use App\Models\UserNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RealtimeNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $candidate;

    private User $employer;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->candidate = User::where('email', 'ungvien@jobconnect.vn')->firstOrFail();
        $this->employer = User::where('email', 'fpt@jobconnect.vn')->firstOrFail();
    }

    private function useReverb(int $port = 6001): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => '100001',
            'broadcasting.connections.reverb.options.host' => '127.0.0.1',
            'broadcasting.connections.reverb.options.port' => $port,
            'broadcasting.connections.reverb.options.scheme' => 'http',
        ]);

        // Kênh được đăng ký vào broadcaster mặc định lúc khởi động (null khi test): đăng ký lại cho Reverb.
        app(BroadcastManager::class)->forgetDrivers();
        require base_path('routes/channels.php');
    }

    public function test_new_notification_is_broadcast_on_the_owner_private_channel(): void
    {
        Event::fake([NotificationCreated::class]);

        $notification = UserNotification::notifyUser($this->candidate->id, 'interview_invited', 'Lời mời phỏng vấn mới', 'Bạn được mời phỏng vấn.', '/candidate/applications');

        Event::assertDispatched(NotificationCreated::class, function (NotificationCreated $event) use ($notification): bool {
            $channels = $event->broadcastOn();
            $payload = $event->broadcastWith();

            return $event->notification->is($notification)
                && $channels[0] instanceof PrivateChannel
                && $channels[0]->name === 'private-App.Models.User.'.$this->candidate->id
                && $event->broadcastAs() === 'notification.created'
                && $payload['title'] === 'Lời mời phỏng vấn mới'
                && $payload['icon'] === 'fa-calendar-check'
                && $payload['has_link'] === true
                && $payload['read_url'] === '/notifications/'.$notification->id.'/read'
                && $payload['unread_count'] === UserNotification::where('user_id', $this->candidate->id)->unread()->count();
        });
    }

    public function test_only_the_owner_can_subscribe_to_their_notification_channel(): void
    {
        $this->useReverb();

        $this->actingAs($this->candidate)->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-App.Models.User.'.$this->candidate->id,
        ])->assertOk()->assertJsonStructure(['auth']);

        $this->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-App.Models.User.'.$this->employer->id,
        ])->assertForbidden();

        auth()->logout();
        $this->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-App.Models.User.'.$this->candidate->id,
        ])->assertForbidden();
    }

    public function test_notification_is_still_saved_when_the_websocket_server_is_down(): void
    {
        $this->useReverb(1);

        $notification = UserNotification::notifyUser($this->employer->id, 'application_submitted', 'Có hồ sơ ứng tuyển mới', 'Nguyễn Văn An vừa nộp hồ sơ.');

        $this->assertNotNull($notification);
        $this->assertDatabaseHas('user_notifications', ['id' => $notification->id, 'user_id' => $this->employer->id]);
    }

    public function test_layout_loads_realtime_client_only_for_signed_in_users_when_reverb_is_enabled(): void
    {
        $this->get(route('home'))->assertDontSee('vendor/realtime/echo.iife.js');
        $this->actingAs($this->candidate)->get(route('home'))->assertDontSee('vendor/realtime/echo.iife.js');

        $this->useReverb();
        $this->actingAs($this->candidate)->get(route('home'))
            ->assertSee('vendor/realtime/echo.iife.js')
            ->assertSee('"userId":'.$this->candidate->id, false)
            ->assertDontSee('test-secret');

        auth()->logout();
        $this->get(route('home'))->assertDontSee('vendor/realtime/echo.iife.js');
    }
}
