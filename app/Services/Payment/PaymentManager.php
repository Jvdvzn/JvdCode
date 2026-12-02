<?php

namespace App\Services\Payment;

use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Resolves the active gateway and centralises persistence.
 *
 * All database writes for payments live here so that controllers stay thin
 * and every gateway benefits from the same audit trail.
 */
class PaymentManager
{
    /** @var array<string, PaymentGateway> */
    private array $gateways = [];

    private string $default;

    public function __construct()
    {
        $this->registerDefaults();
    }

    private function registerDefaults(): void
    {
        $zarinpal = new ZarinpalGateway(config('services.zarinpal', []));
        $this->gateways[$zarinpal->name()] = $zarinpal;

        // The fake gateway exists only outside production. Production code
        // paths are identical — it just never contacts a real bank.
        if (app()->environment(['local', 'testing'])) {
            $fake = new FakeGateway;
            $this->gateways[$fake->name()] = $fake;
        }

        $configured = config('services.payment.default', ZarinpalGateway::NAME);

        // Prefer the configured default, but never hand back a gateway that
        // cannot settle — fall back to the first usable one instead.
        $this->default = isset($this->gateways[$configured]) && $this->gateways[$configured]->isConfigured()
            ? $configured
            : ($this->firstConfigured() ?? $configured);
    }

    private function firstConfigured(): ?string
    {
        foreach ($this->gateways as $name => $gateway) {
            if ($gateway->isConfigured()) {
                return $name;
            }
        }

        return null;
    }

    public function register(PaymentGateway $gateway): void
    {
        $this->gateways[$gateway->name()] = $gateway;
    }

    /** Gateways usable right now, for the checkout selector. */
    public function available(): array
    {
        return array_values(array_filter(
            $this->gateways,
            fn (PaymentGateway $gateway) => $gateway->isConfigured(),
        ));
    }

    /** @return array<string, string> name => label */
    public function availableOptions(): array
    {
        $options = [];
        foreach ($this->available() as $gateway) {
            $options[$gateway->name()] = $gateway->label();
        }

        return $options;
    }

    public function driver(?string $name = null): PaymentGateway
    {
        $name = $name ?: $this->default;

        $gateway = $this->gateways[$name] ?? null;

        if ($gateway === null || ! $gateway->isConfigured()) {
            // A gateway that is present but unconfigured must never be picked;
            // fall back so checkout can still complete in development.
            $fallback = $this->firstConfigured();

            if ($fallback === null) {
                throw new RuntimeException("Payment gateway [{$name}] is not configured.");
            }

            $gateway = $this->gateways[$fallback];
        }

        return $gateway;
    }

    public function hasAvailableGateway(): bool
    {
        return $this->available() !== [];
    }

    /* ------------------------------------------------------------
       Persistence helpers
       ------------------------------------------------------------ */

    /**
     * Record the request we sent and the authority we got back.
     *
     * @param  array<string, mixed>  $request
     * @param  array<string, mixed>  $response
     */
    public function recordRequest(Payment $payment, array $request, array $response, string $status): void
    {
        $payment->transactions()->create([
            'type' => 'request',
            'status' => $status,
            'request' => $this->scrub($request),
            'response' => $this->scrub($response),
        ]);
    }

    /**
     * @param  array<string, mixed>  $request
     * @param  array<string, mixed>  $response
     */
    public function recordVerify(Payment $payment, array $request, array $response, string $status): void
    {
        $payment->transactions()->create([
            'type' => 'verify',
            'status' => $status,
            'request' => $this->scrub($request),
            'response' => $this->scrub($response),
        ]);
    }

    /** Strip anything that must never reach a log or API response. */
    private function scrub(array $payload): array
    {
        $blocked = ['merchant_id', 'password', 'secret', 'token', 'api_key'];

        foreach ($blocked as $key) {
            if (array_key_exists($key, $payload)) {
                $payload[$key] = '***';
            }
        }

        return $payload;
    }

    /** Log an unexpected gateway failure with enough context to debug. */
    public function logFailure(string $stage, PaymentException $exception, ?int $paymentId = null): void
    {
        Log::error("Payment {$stage} failed", [
            'module' => 'payments',
            'stage' => $stage,
            'payment_id' => $paymentId,
            'provider_code' => $exception->providerCode,
            'message' => $exception->getMessage(),
        ]);
    }
}
