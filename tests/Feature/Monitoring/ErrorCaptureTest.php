<?php

namespace Tests\Feature\Monitoring;

use App\Enums\ErrorSeverity;
use App\Enums\UserRole;
use App\Models\ErrorEvent;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorCaptureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['error-monitor.enabled' => true]);
    }

    public function test_a_thrown_exception_is_stored_with_request_context(): void
    {
        Route::get('/_monitor/boom', function (): void {
            throw new RuntimeException('Boom from the capture test');
        });

        $this->get('/_monitor/boom?filter=abc')->assertStatus(500);

        $event = ErrorEvent::query()->sole();

        $this->assertSame(ErrorSeverity::Critical, $event->severity);
        $this->assertSame('open', $event->status->value);
        $this->assertSame('server', $event->source);
        $this->assertStringContainsString('Boom from the capture test', $event->message);
        $this->assertSame(RuntimeException::class, $event->exception_class);
        $this->assertSame(64, strlen($event->fingerprint));
        $this->assertSame('GET', $event->method);
        $this->assertStringContainsString('/_monitor/boom?filter=abc', (string) $event->url);
        $this->assertNotNull($event->trace);
        $this->assertNotEmpty($event->public_id);
        $this->assertSame(['filter' => 'abc'], $event->request_context['query']);
    }

    public function test_the_same_defect_keeps_a_stable_fingerprint(): void
    {
        Route::get('/_monitor/repeat', function (): void {
            throw new RuntimeException('Repeated failure');
        });

        $this->get('/_monitor/repeat')->assertStatus(500);
        $this->get('/_monitor/repeat')->assertStatus(500);

        $events = ErrorEvent::query()->get();

        $this->assertCount(2, $events);
        $this->assertSame($events[0]->fingerprint, $events[1]->fingerprint);
    }

    public function test_http_404_is_recorded_and_throttled_per_path(): void
    {
        $this->get('/no-such-page-for-monitor')->assertNotFound();
        $this->get('/no-such-page-for-monitor')->assertNotFound();

        $event = ErrorEvent::query()->sole();

        $this->assertSame('http', $event->source);
        $this->assertSame(404, $event->http_status);
        $this->assertSame(ErrorSeverity::Warning, $event->severity);
        $this->assertStringContainsString('HTTP 404', $event->message);
    }

    public function test_json_validation_failures_are_recorded_as_info(): void
    {
        Route::post('/_monitor/validate', function (Request $request): array {
            $request->validate(['name' => ['required', 'string']]);

            return ['ok' => true];
        });

        $this->postJson('/_monitor/validate', [])->assertStatus(422);

        $event = ErrorEvent::query()->sole();

        $this->assertSame(422, $event->http_status);
        $this->assertSame(ErrorSeverity::Info, $event->severity);
        $this->assertSame('http', $event->source);
    }

    public function test_form_validation_redirects_are_not_logged_as_errors(): void
    {
        Route::post('/_monitor/form', function (Request $request): string {
            $request->validate(['name' => ['required']]);

            return 'ok';
        });

        $this->post('/_monitor/form', [])->assertRedirect();

        $this->assertSame(0, ErrorEvent::query()->count());
    }

    public function test_passwords_tokens_and_cards_are_redacted(): void
    {
        Route::post('/_monitor/secret', function (): void {
            throw new RuntimeException('Request failed with password=Hunter2Secret and Authorization: Bearer abcdefghijklmnop');
        });

        $this->post('/_monitor/secret', [
            'password' => 'Hunter2Secret',
            'card_number' => '6037991234567890',
            'note' => 'ordinary value',
        ])->assertStatus(500);

        $event = ErrorEvent::query()->sole();
        $payload = json_encode($event->request_context);

        $this->assertStringNotContainsString('Hunter2Secret', $event->message);
        $this->assertStringContainsString('[redacted]', $event->message);
        $this->assertStringNotContainsString('6037991234567890', (string) $payload);
        $this->assertStringNotContainsString('Hunter2Secret', (string) $payload);
        $this->assertSame('[redacted]', $event->request_context['body']['password']);
        $this->assertSame('ordinary value', $event->request_context['body']['note']);
    }

    public function test_logged_payment_failures_become_critical_payment_events(): void
    {
        Log::error('Payment request failed', [
            'module' => 'payments',
            'stage' => 'request',
            'payment_id' => 77,
        ]);

        $event = ErrorEvent::query()->sole();

        $this->assertSame('payment', $event->source);
        $this->assertSame('payments', $event->module);
        $this->assertSame(ErrorSeverity::Critical, $event->severity);
        $this->assertSame(77, $event->request_context['payment_id']);
    }

    public function test_failed_logins_are_recorded_without_the_password(): void
    {
        User::factory()->role(UserRole::Admin)->create(['email' => 'admin@akoptic.test']);

        $this->post('/login', [
            'identifier' => 'admin@akoptic.test',
            'password' => 'do-not-store-this-password',
        ])->assertRedirect();

        $event = ErrorEvent::query()->where('source', 'auth')->sole();

        $this->assertSame('auth', $event->module);
        $this->assertSame(ErrorSeverity::Warning, $event->severity);
        $this->assertStringContainsString('admin@akoptic.test', $event->message);
        $this->assertStringNotContainsString(
            'do-not-store-this-password',
            json_encode($event->request_context),
        );
    }

    public function test_a_successful_login_creates_no_auth_error(): void
    {
        User::factory()->role(UserRole::Admin)->create([
            'email' => 'good@akoptic.test',
            'password' => bcrypt('secret-password'),
            'is_active' => true,
        ]);

        $this->post('/login', ['identifier' => 'good@akoptic.test', 'password' => 'secret-password'])
            ->assertRedirect();

        $this->assertSame(0, ErrorEvent::query()->count());
    }

    public function test_the_monitor_can_be_switched_off_from_the_panel(): void
    {
        StoreSetting::set('error_monitor.enabled', '0', 'boolean');

        $this->get('/another-missing-page')->assertNotFound();

        $this->assertSame(0, ErrorEvent::query()->count());
    }

    public function test_monitored_paths_are_ignored(): void
    {
        $this->get('/up')->assertOk();

        $this->assertSame(0, ErrorEvent::query()->count());
    }

    public function test_a_failed_registration_is_recorded_without_the_submitted_values(): void
    {
        $this->post('/register', [
            'name' => 'Probe User',
            'email' => 'not-an-email',
            'phone' => '123',
            'password' => 'SuperSecret123',
            'password_confirmation' => 'SuperSecret123',
        ])->assertSessionHasErrors(['email', 'phone']);

        $event = ErrorEvent::query()->where('source', 'auth')->sole();

        $this->assertSame('warning', $event->severity->value);
        $this->assertSame('auth', $event->module);
        $this->assertStringContainsString('Failed registration attempt', $event->message);
        $this->assertStringContainsString('email', $event->message);
        $context = json_encode($event->request_context);
        $this->assertStringNotContainsString('SuperSecret123', $context);
        $this->assertStringNotContainsString('not-an-email', $context);
    }
}
