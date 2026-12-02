<?php

namespace Tests\Feature\Monitoring;

use App\Enums\UserRole;
use App\Jobs\NotifyCriticalError;
use App\Models\ErrorEvent;
use App\Models\StoreSetting;
use App\Models\User;
use App\Notifications\CriticalErrorNotification;
use App\Services\Monitoring\TelegramErrorNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_monitor/alert', function (): void {
            throw new RuntimeException('Critical notification trigger');
        });
    }

    public function test_a_critical_error_queues_one_alert(): void
    {
        Queue::fake();

        $this->get('/_monitor/alert')->assertStatus(500);

        $this->assertSame(1, ErrorEvent::query()->count());
        Queue::assertPushed(NotifyCriticalError::class, 1);
    }

    public function test_warnings_do_not_queue_alerts(): void
    {
        Queue::fake();

        $this->get('/missing-page-for-alerting')->assertNotFound();

        $this->assertSame(1, ErrorEvent::query()->count());
        Queue::assertNotPushed(NotifyCriticalError::class);
    }

    public function test_duplicate_critical_errors_are_throttled(): void
    {
        Queue::fake();

        $this->get('/_monitor/alert')->assertStatus(500);
        $this->get('/_monitor/alert')->assertStatus(500);

        $this->assertSame(2, ErrorEvent::query()->count());
        Queue::assertPushed(NotifyCriticalError::class, 1);
    }

    public function test_the_job_notifies_every_active_administrator(): void
    {
        $superAdmin = User::factory()->role(UserRole::SuperAdmin)->create();
        $admin = User::factory()->role(UserRole::Admin)->create();
        User::factory()->role(UserRole::Admin)->inactive()->create();
        User::factory()->role(UserRole::Customer)->create();

        $event = ErrorEvent::factory()->critical()->create();

        (new NotifyCriticalError($event->getKey()))->handle(app(TelegramErrorNotifier::class));

        $this->assertSame(2, \DB::table('notifications')->count());
        $this->assertSame(1, $superAdmin->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());

        $data = $superAdmin->notifications()->first()->data;

        $this->assertSame($event->public_id, $data['public_id']);
        $this->assertStringContainsString(mb_substr($event->shortMessage(160), 0, 20), $data['message']);
        $this->assertStringContainsString($event->public_id, $data['url']);
    }

    public function test_telegram_receives_the_alert_when_configured(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        config([
            'error-monitor.telegram.enabled' => true,
            'error-monitor.telegram.token' => 'test-bot-token',
            'error-monitor.telegram.chat_id' => '-100123456',
        ]);
        StoreSetting::set('error_monitor.telegram_enabled', '1', 'boolean');

        User::factory()->role(UserRole::Admin)->create();

        $event = ErrorEvent::factory()->critical()->create(['message' => 'Gateway exploded']);

        (new NotifyCriticalError($event->getKey()))->handle(app(TelegramErrorNotifier::class));

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'api.telegram.org/bottest-bot-token/sendMessage')
                && $request['chat_id'] === '-100123456'
                && str_contains($request['text'], 'Gateway exploded');
        });
    }

    public function test_telegram_is_not_called_when_disabled(): void
    {
        Http::fake();

        config([
            'error-monitor.telegram.enabled' => true,
            'error-monitor.telegram.token' => 'test-bot-token',
            'error-monitor.telegram.chat_id' => '-100123456',
        ]);
        StoreSetting::set('error_monitor.telegram_enabled', '0', 'boolean');

        $event = ErrorEvent::factory()->critical()->create();

        (new NotifyCriticalError($event->getKey()))->handle(app(TelegramErrorNotifier::class));

        Http::assertNothingSent();
    }

    public function test_a_failing_telegram_api_does_not_break_the_alert(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false], 500)]);

        config([
            'error-monitor.telegram.enabled' => true,
            'error-monitor.telegram.token' => 'test-bot-token',
            'error-monitor.telegram.chat_id' => '-100123456',
        ]);
        StoreSetting::set('error_monitor.telegram_enabled', '1', 'boolean');

        $admin = User::factory()->role(UserRole::Admin)->create();
        $event = ErrorEvent::factory()->critical()->create();

        (new NotifyCriticalError($event->getKey()))->handle(app(TelegramErrorNotifier::class));

        $this->assertSame(1, $admin->notifications()->count());
    }

    public function test_the_notification_payload_points_at_the_detail_page(): void
    {
        $event = ErrorEvent::factory()->critical()->create();

        $payload = (new CriticalErrorNotification($event))->toArray(new User);

        $this->assertSame(route('admin.monitoring.errors.show', $event), $payload['url']);
        $this->assertSame('critical', $payload['severity']);
        $this->assertNotEmpty($payload['title']);
    }
}
