<?php

namespace App\Services\Assistant;

use App\Models\AssistantSetting;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\StoreSetting;
use App\Support\Money;
use App\Support\StoreContact;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * The Smart AI Assistant's answer engine.
 *
 * Any OpenAI-compatible chat-completions endpoint works: base URL, model and
 * key are administrator settings. The assistant is grounded with the shop's
 * own facts and products and is explicitly forbidden from inventing prices or
 * stock; when it is unsure it emits the handoff token and no answer is sent.
 *
 * The module is independent of any messaging channel. Instagram automation
 * used to call this same engine; it has been removed.
 */
class SmartAssistant
{
    public const DEFAULT_HANDOFF_TOKEN = '[[HANDOFF]]';

    public function __construct(protected ProductContext $products) {}

    public function isEnabled(): bool
    {
        return (bool) AssistantSetting::get('enabled', false)
            && filled(AssistantSetting::get('api_key'))
            && filled(AssistantSetting::get('model'));
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     */
    public function reply(string $incoming, array $history = [], ?string $searchTerm = null): ?string
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $limits = config('assistant.limits');

        $text = $this->sendMessages(
            array_merge(
                [['role' => 'system', 'content' => $this->systemPrompt($searchTerm)]],
                array_slice($history, -(int) $limits['history_messages']),
                [['role' => 'user', 'content' => $incoming]],
            ),
            450,
            0.3,
        );

        if ($text === null || str_contains($text, $this->handoffToken())) {
            return null;
        }

        $limit = (int) config('assistant.limits.max_reply_characters', 700);

        return mb_strlen($text) > $limit ? mb_substr($text, 0, $limit) : $text;
    }

    /**
     * Generic completion used by the editorial draft workflow. Unlike reply(),
     * this does not apply the handoff/FAQ rules — the caller supplies its own
     * system prompt and reviews the result before anything is saved.
     */
    public function complete(string $systemPrompt, string $userPrompt, int $maxTokens = 1600): ?string
    {
        if (! $this->isEnabled()) {
            return null;
        }

        return $this->sendMessages([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ], $maxTokens, 0.4);
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function sendMessages(array $messages, int $maxTokens, float $temperature): ?string
    {
        $apiKey = (string) AssistantSetting::get('api_key');
        $baseUrl = rtrim((string) AssistantSetting::get('base_url', ''), '/');

        if ($apiKey === '' || $baseUrl === '') {
            return null;
        }

        $limits = config('assistant.limits');

        $payload = [
            'model' => (string) AssistantSetting::get('model'),
            'temperature' => $temperature,
            'max_tokens' => $maxTokens,
            'messages' => $messages,
        ];

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout((int) $limits['timeout'])
                ->connectTimeout((int) $limits['connect_timeout'])
                ->retry((int) $limits['retries'], 400, throw: false)
                ->post($baseUrl.'/chat/completions', $payload);
        } catch (Throwable $exception) {
            Log::warning('Assistant request failed', ['reason' => $exception->getMessage()]);

            return null;
        }

        if ($response->failed()) {
            Log::warning('Assistant request rejected', ['status' => $response->status()]);

            return null;
        }

        $text = trim((string) $response->json('choices.0.message.content', ''));

        return $text !== '' ? $text : null;
    }

    /**
     * The system prompt, exposed so the dashboard can show exactly what the
     * model is told and the CLI can print the grounding context.
     */
    public function systemPrompt(?string $searchTerm = null): string
    {
        $custom = trim((string) AssistantSetting::get('system_prompt', ''));

        $storeName = StoreContact::name();

        $facts = array_filter([
            'نام فروشگاه: '.$storeName,
            StoreContact::address() !== null ? 'آدرس: '.StoreContact::address() : null,
            StoreContact::phone() !== null ? 'تلفن: '.StoreContact::phone() : null,
            StoreContact::tagline() !== null ? 'شعار: '.StoreContact::tagline() : null,
            filled(AssistantSetting::get('extra_facts')) ? "اطلاعات تکمیلی:\n".AssistantSetting::get('extra_facts') : null,
        ]);

        $products = $this->products->contextLines($searchTerm, (int) config('assistant.product_context_size', 8));

        $rules = [
            'تو دستیار فروش فروشگاه عینک «'.$storeName.'» هستی.',
            'فقط به زبان فارسی و کوتاه (حداکثر ۳ پاراگراف) پاسخ بده.',
            'فقط از اطلاعات زیر استفاده کن. قیمت، موجودی یا مشخصات هیچ محصولی را از خودت نساز.',
            'اگر پاسخ در اطلاعات زیر نیست یا مطمئن نیستی، فقط بنویس '.$this->handoffToken().' و چیز دیگری ننویس.',
            'لینک محصول را همان‌طور که آمده کامل بنویس.',
            'از ایموجی حداکثر یکی استفاده کن.',
        ];

        if ($custom !== '') {
            $rules[] = 'دستور اضافی مدیر: '.$custom;
        }

        $shipping = $this->shippingContext();
        $policies = $this->policyContext();
        $faqs = $this->faqContext();
        $catalogue = $this->catalogueContext();

        $prompt = implode("\n", $rules)
            ."\n\nاطلاعات فروشگاه:\n".implode("\n", $facts)
            ."\n\nمحصولات مرتبط:\n".($products === [] ? 'محصولی یافت نشد.' : implode("\n", $products));

        if ($shipping !== '') {
            $prompt .= "\n\nارسال و پرداخت:\n".$shipping;
        }

        if ($policies !== []) {
            $prompt .= "\n\nسیاست‌های فروشگاه:\n".implode("\n", $policies);
        }

        if ($faqs !== []) {
            $prompt .= "\n\nپرسش‌های متداول:\n".implode("\n", $faqs);
        }

        if ($catalogue !== []) {
            $prompt .= "\n\nدسته‌ها و برندها:\n".implode("\n", $catalogue);
        }

        return mb_substr($prompt, 0, 9000);
    }

    /**
     * Shipping methods and free-shipping threshold, exactly as the checkout
     * reads them. Empty when the owner has not configured them.
     */
    private function shippingContext(): string
    {
        $lines = [];

        $methods = StoreSetting::get('shipping_methods');

        if (is_array($methods)) {
            foreach ($methods as $method) {
                if (! is_array($method) || blank($method['label'] ?? null)) {
                    continue;
                }

                $line = $method['label'];
                $line .= isset($method['fee']) ? ' — هزینه: '.Money::format((int) $method['fee']).' تومان' : '';
                $line .= filled($method['eta'] ?? null) ? ' — زمان: '.$method['eta'] : '';
                $lines[] = $line;
            }
        }

        $threshold = (int) StoreSetting::get('shipping_free_threshold', 0);

        if ($threshold > 0) {
            $lines[] = 'ارسال رایگان برای سفارش‌های بالای '.Money::format($threshold).' تومان.';
        }

        return implode("\n", $lines);
    }

    /**
     * Owner-written policy pages (about / returns / privacy), shortened so the
     * prompt stays small.
     *
     * @return array<int, string>
     */
    private function policyContext(): array
    {
        return Page::query()
            ->published()
            ->whereIn('slug', ['about', 'returns', 'privacy'])
            ->orderBy('id')
            ->get(['title', 'slug', 'body'])
            ->map(fn (Page $page) => $page->title.': '.Str::limit(trim(strip_tags((string) $page->body)), 300))
            ->filter(fn (string $line) => trim($line) !== ':')
            ->values()
            ->all();
    }

    /** @return array<int, string> */
    private function faqContext(): array
    {
        return Faq::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->limit(6)
            ->get(['question', 'answer'])
            ->map(fn (Faq $faq) => 'پرسش: '.$faq->question.' — پاسخ: '.Str::limit(trim(strip_tags((string) $faq->answer)), 220))
            ->values()
            ->all();
    }

    /** @return array<int, string> */
    private function catalogueContext(): array
    {
        $categories = Category::query()
            ->active()
            ->orderBy('position')
            ->limit(10)
            ->pluck('name')
            ->all();

        $brands = Brand::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->limit(10)
            ->pluck('name')
            ->all();

        return array_filter([
            $categories !== [] ? 'دسته‌ها: '.implode('، ', $categories) : null,
            $brands !== [] ? 'برندها: '.implode('، ', $brands) : null,
        ]);
    }

    public function handoffToken(): string
    {
        $token = trim((string) AssistantSetting::get('handoff_token', self::DEFAULT_HANDOFF_TOKEN));

        return $token !== '' ? $token : self::DEFAULT_HANDOFF_TOKEN;
    }
}
