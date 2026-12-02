<?php

namespace Tests\Feature\Monitoring;

use App\Models\ErrorEvent;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendIngestionTest extends TestCase
{
    use RefreshDatabase;

    private const AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'error',
            'message' => 'TypeError: Cannot read properties of undefined (reading "price")',
            'name' => 'TypeError',
            'file' => 'https://shop.test/build/assets/product-abc123.js',
            'line' => 88,
            'stack' => "TypeError: x\n    at productDetail (product.js:88:12)",
            'severity' => 'error',
            'page' => 'https://shop.test/product/rayban',
        ], $overrides);
    }

    public function test_a_guest_browser_error_is_stored(): void
    {
        $this->withHeader('User-Agent', self::AGENT)
            ->postJson('/monitoring/frontend', $this->payload())
            ->assertOk()
            ->assertJson(['ok' => true]);

        $event = ErrorEvent::query()->sole();

        $this->assertSame('javascript', $event->source);
        $this->assertSame('error', $event->severity->value);
        $this->assertSame('storefront', $event->module);
        $this->assertStringContainsString('Cannot read properties', $event->message);
        $this->assertSame(88, $event->line);
        $this->assertSame('Chrome 131', $event->browser);
        $this->assertSame('Windows', $event->platform);
        $this->assertSame('error', $event->request_context['type']);
        $this->assertNull($event->user_id);
    }

    public function test_rejected_promises_and_http_failures_use_the_right_severity(): void
    {
        $this->postJson('/monitoring/frontend', $this->payload([
            'type' => 'unhandledrejection',
            'message' => 'Unhandled promise rejection: cart is undefined',
            'severity' => 'error',
        ]))->assertOk();

        $this->postJson('/monitoring/frontend', $this->payload([
            'type' => 'http',
            'message' => 'Fetch failed: POST /checkout → HTTP 500',
            'severity' => 'critical',
            'request_url' => 'https://shop.test/checkout',
            'method' => 'post',
            'http_status' => 500,
        ]))->assertOk();

        $events = ErrorEvent::query()->orderBy('id')->get();

        $this->assertSame('unhandledrejection', $events[0]->request_context['type']);
        $this->assertSame('critical', $events[1]->severity->value);
        $this->assertSame(500, $events[1]->request_context['http_status']);
        $this->assertSame('POST', $events[1]->request_context['method']);
    }

    public function test_tokens_in_the_payload_are_redacted_before_storage(): void
    {
        $this->postJson('/monitoring/frontend', $this->payload([
            'message' => 'Request failed token=super-secret-token-value',
            'stack' => 'password=my-plain-password',
        ]))->assertOk();

        $event = ErrorEvent::query()->sole();

        $this->assertStringNotContainsString('super-secret-token-value', $event->message);
        $this->assertStringNotContainsString('my-plain-password', (string) $event->trace);
        $this->assertStringContainsString('[redacted]', $event->message);
    }

    public function test_an_oversized_payload_is_rejected_with_413(): void
    {
        $this->postJson('/monitoring/frontend', $this->payload([
            'message' => str_repeat('a', 20_000),
        ]))->assertStatus(413);

        $this->assertSame(0, ErrorEvent::query()->count());
    }

    public function test_missing_messages_and_unknown_types_are_rejected(): void
    {
        $this->postJson('/monitoring/frontend', ['message' => ''])->assertStatus(422);
        $this->postJson('/monitoring/frontend', $this->payload(['type' => 'made-up']))->assertStatus(422);

        $this->assertSame(0, ErrorEvent::query()->count());
    }

    public function test_the_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/monitoring/frontend', $this->payload(['message' => 'Error number '.$i]))
                ->assertOk();
        }

        $this->postJson('/monitoring/frontend', $this->payload(['message' => 'One too many']))
            ->assertStatus(429);
    }

    public function test_frontend_capture_can_be_disabled(): void
    {
        StoreSetting::set('error_monitor.frontend', '0', 'boolean');

        $this->postJson('/monitoring/frontend', $this->payload())->assertOk();

        $this->assertSame(0, ErrorEvent::query()->count());
    }
}
