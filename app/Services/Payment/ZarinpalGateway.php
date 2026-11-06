<?php

namespace App\Services\Payment;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Zarinpal v4 REST gateway.
 *
 * Built against the official docs (zarinpal.com/docs/paymentGateway):
 *
 *   POST /pg/v4/payment/request.json   → {data:{code:100, authority}, errors}
 *   GET  /pg/StartPay/{authority}      → buyer redirect
 *   POST /pg/v4/payment/verify.json    → {data:{code:100|101, ref_id}}
 *   POST /pg/v4/payment/reverse.json   → instant reversal, ≤30 min
 *
 * Two behaviours matter and are handled explicitly:
 *
 *  1. `currency: "IRT"` is sent so `amount` is interpreted as Toman. Without
 *     it the provider treats the value as Rial, which would charge 1/10th of
 *     the intended amount.
 *  2. Verify returns code 100 only on the *first* call and 101 on every
 *     repeat. Both mean "paid" — treating only 100 as success breaks any
 *     customer who refreshes the callback page.
 *
 * Credentials come from config/services.php → env(). Sandbox host is selected
 * by APP_ENV=local unless ZARINPAL_SANDBOX is forced.
 */
class ZarinpalGateway implements PaymentGateway
{
    public const NAME = 'zarinpal';

    /** Codes returned by verify that mean the money actually moved. */
    private const SUCCESS_CODES = ['100', '101'];

    public function __construct(private readonly array $config) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function label(): string
    {
        return 'درگاه پرداخت زرین‌پال';
    }

    public function isConfigured(): bool
    {
        return filled($this->merchantId())
            && filled($this->baseUrl());
    }

    public function supportsRefund(): bool
    {
        // Zarinpal's reverse endpoint is fully documented but requires the
        // server IP to be registered in the merchant panel and only works
        // within 30 minutes. Enabled only when explicitly opted in.
        return (bool) ($this->config['refund_enabled'] ?? false) && $this->isConfigured();
    }

    public function request(array $payload): PaymentResult
    {
        $amount = (int) $payload['amount'];

        if ($amount <= 0) {
            throw new PaymentException('مبلغ پرداخت نامعتبر است.', 'invalid_amount');
        }

        $body = array_filter([
            'merchant_id' => $this->merchantId(),
            'currency' => 'IRT',
            'amount' => $amount,
            'description' => mb_substr($payload['description'], 0, 500),
            'callback_url' => $payload['callback_url'],
            'metadata' => array_filter([
                'mobile' => $payload['mobile'] ?? null,
                'email' => $payload['email'] ?? null,
                'order_id' => $payload['order_id'] ?? null,
            ]),
        ], fn ($value) => $value !== null && $value !== []);

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])
            ->timeout(20)
            ->retry(2, 500, throw: false)
            ->post($this->baseUrl().'/pg/v4/payment/request.json', $body);

        $raw = $response->json() ?? ['http_status' => $response->status(), 'body' => $response->body()];

        if ($response->failed()) {
            Log::warning('Zarinpal request HTTP failure', ['status' => $response->status(), 'body' => $raw]);

            throw new PaymentException(
                'ارتباط با درگاه پرداخت برقرار نشد. لطفاً دوباره تلاش کنید.',
                'http_'.$response->status(),
                $raw,
            );
        }

        $code = (string) data_get($raw, 'data.code', data_get($raw, 'errors.code'));

        if ($code !== '100' || ! filled(data_get($raw, 'data.authority'))) {
            $message = (string) (data_get($raw, 'errors.message') ?? 'درگاه پرداخت درخواست را نپذیرفت.');

            throw new PaymentException($this->translate($message, (string) $code), $code, $raw);
        }

        $authority = (string) data_get($raw, 'data.authority');

        return PaymentResult::redirect(
            $authority,
            $this->startPayUrl($authority),
            $raw,
        );
    }

    public function verify(array $payload): PaymentResult
    {
        $authority = (string) ($payload['authority'] ?? '');
        $amount = (int) ($payload['amount'] ?? 0);

        if ($authority === '' || $amount <= 0) {
            throw new PaymentException('اطلاعات تراکنش ناقص است.', 'invalid_payload');
        }

        $body = [
            'merchant_id' => $this->merchantId(),
            'currency' => 'IRT',
            'amount' => $amount,
            'authority' => $authority,
        ];

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])
            ->timeout(20)
            ->retry(2, 500, throw: false)
            ->post($this->baseUrl().'/pg/v4/payment/verify.json', $body);

        $raw = $response->json() ?? ['http_status' => $response->status(), 'body' => $response->body()];

        if ($response->failed()) {
            Log::warning('Zarinpal verify HTTP failure', ['status' => $response->status(), 'body' => $raw]);

            throw new PaymentException(
                'تأیید پرداخت ممکن نشد. وضعیت حساب شما بررسی می‌شود.',
                'http_'.$response->status(),
                $raw,
            );
        }

        $code = (string) data_get($raw, 'data.code', data_get($raw, 'errors.code'));

        // 100 = verified now, 101 = already verified earlier. Both are paid.
        if (in_array($code, self::SUCCESS_CODES, true)) {
            return PaymentResult::verified(
                authority: $authority,
                refId: data_get($raw, 'data.ref_id') !== null ? (string) data_get($raw, 'data.ref_id') : null,
                cardHash: data_get($raw, 'data.card_hash'),
                cardPan: data_get($raw, 'data.card_pan'),
                raw: $raw,
            );
        }

        $message = (string) (data_get($raw, 'errors.message') ?? 'پرداخت تأیید نشد.');

        return PaymentResult::failed(
            $this->translate($message, $code),
            $code,
            $raw,
            $authority,
        );
    }

    public function refund(PaymentRefundRequest $request): PaymentResult
    {
        if (! $this->supportsRefund()) {
            throw new PaymentException('استرداد خودکار برای این درگاه فعال نیست.', 'refund_disabled');
        }

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])
            ->timeout(20)
            ->post($this->baseUrl().'/pg/v4/payment/reverse.json', [
                'merchant_id' => $this->merchantId(),
                'authority' => $request->authority,
            ]);

        $raw = $response->json() ?? ['http_status' => $response->status(), 'body' => $response->body()];
        $code = (string) data_get($raw, 'data.code', data_get($raw, 'errors.code'));

        if ($code === '100') {
            return new PaymentResult(
                successful: true,
                authority: $request->authority,
                message: 'مبلغ با موفقیت استرداد داده شد.',
                raw: $raw,
            );
        }

        $message = (string) (data_get($raw, 'errors.message') ?? 'استرداد انجام نشد.');

        return PaymentResult::failed($this->translate($message, $code), $code, $raw, $request->authority);
    }

    /* ------------------------------------------------------------
       Configuration
       ------------------------------------------------------------ */

    private function merchantId(): ?string
    {
        $id = $this->config['merchant_id'] ?? null;

        return filled($id) ? $id : null;
    }

    private function baseUrl(): string
    {
        $configured = $this->config['base_url'] ?? null;

        if (filled($configured)) {
            return rtrim($configured, '/');
        }

        return (bool) ($this->config['sandbox'] ?? false)
            ? 'https://sandbox.zarinpal.com'
            : 'https://payment.zarinpal.com';
    }

    public function startPayUrl(string $authority): string
    {
        return $this->baseUrl().'/pg/StartPay/'.$authority;
    }

    /** Provider messages are Persian already; keep them, fall back to generic. */
    private function translate(string $message, string $code): string
    {
        return match ($code) {
            '-50' => 'مبلغ پرداخت‌شده با مبلغ درخواستی یکسان نیست.',
            '-51' => 'پرداخت انجام نشد یا منقضی شده است.',
            '-53' => 'این تراکنش به این درگاه تعلق ندارد.',
            '-54' => 'تراکنش نامعتبر است.',
            '-10', '-11' => 'درگاه پرداخت در دسترس نیست. لطفاً بعداً تلاش کنید.',
            '-12' => 'تعداد درخواست‌ها زیاد است. کمی صبر کنید و دوباره تلاش کنید.',
            '-41' => 'مبلغ درخواستی بیش از حد مجاز است.',
            default => $message !== '' ? $message : 'خطا در ارتباط با درگاه پرداخت.',
        };
    }
}
