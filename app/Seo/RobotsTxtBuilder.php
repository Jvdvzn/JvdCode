<?php

namespace App\Seo;

use App\Models\StoreSetting;

/**
 * Builds robots.txt dynamically.
 *
 * Search/answer crawlers (Google, Bing, OpenAI search, Perplexity) are allowed
 * explicitly so they are not affected by unrelated wildcard experiments, while
 * the private areas stay disallowed for every group. AI *training* crawlers
 * follow the owner's policy from the SEO settings; the default preserves the
 * site's previous "allow everything public" behaviour.
 */
class RobotsTxtBuilder
{
    /** Paths no crawler may enter. Never contains public assets. */
    public const PRIVATE_PATHS = [
        '/admin',
        '/account',
        '/cart',
        '/checkout',
        '/wishlist',
        '/login',
        '/register',
        '/forgot-password',
        '/reset-password',
        '/configure',
        '/payment',
        '/prescriptions',
        '/search',
        '/suggest',
        '/monitoring',
        '/webhooks',
        '/dev',
        '/up',
    ];

    /** Crawlers used to index pages and to answer user questions. */
    public const SEARCH_BOTS = [
        'Googlebot',
        'Bingbot',
        'OAI-SearchBot',
        'PerplexityBot',
        'ChatGPT-User',
        'Perplexity-User',
    ];

    /** Crawlers that collect content for model training. */
    public const TRAINING_BOTS = [
        'GPTBot',
        'Google-Extended',
        'CCBot',
        'ClaudeBot',
        'anthropic-ai',
        'Bytespider',
        'Amazonbot',
        'Applebot-Extended',
        'Meta-ExternalAgent',
    ];

    /** AI answer crawlers that a "block AI" policy also stops. */
    private const ANSWER_BOTS = ['OAI-SearchBot', 'PerplexityBot', 'ChatGPT-User', 'Perplexity-User'];

    public function build(string $sitemapUrl): string
    {
        $policy = $this->policy();
        $blocks = [];

        $blocks[] = $this->header();
        $blocks[] = $this->allowBlock('*');

        foreach (self::SEARCH_BOTS as $bot) {
            $blocks[] = $this->allowBlock($bot);
        }

        if ($policy === 'block_ai') {
            foreach (array_unique(array_merge(self::TRAINING_BOTS, self::ANSWER_BOTS)) as $bot) {
                $blocks[] = $this->denyBlock($bot);
            }
        } elseif ($policy === 'search_only') {
            foreach (self::TRAINING_BOTS as $bot) {
                $blocks[] = $this->denyBlock($bot);
            }
        }

        $blocks[] = 'Sitemap: '.$sitemapUrl;

        return implode("\n", $blocks)."\n";
    }

    /** A short, factual summary for the SEO readiness dashboard. */
    public function summary(): array
    {
        return [
            'policy' => $this->policy(),
            'search_bots' => self::SEARCH_BOTS,
            'training_bots' => self::TRAINING_BOTS,
            'training_allowed' => $this->policy() === 'allow_all',
        ];
    }

    public function policy(): string
    {
        $policy = (string) StoreSetting::get('ai_crawler_policy', 'allow_all');

        return in_array($policy, ['allow_all', 'search_only', 'block_ai'], true) ? $policy : 'allow_all';
    }

    private function header(): string
    {
        return "# robots.txt for ".config('app.name')."\n"
            ."# Search and AI answer crawlers are explicitly allowed into public pages.\n"
            ."# AI training crawlers follow the administrator policy: ".$this->policy()."\n"
            ."# Private areas are disallowed for every group; assets under /build, /images and /storage stay crawlable.\n";
    }

    private function allowBlock(string $agent): string
    {
        return $this->block($agent, false);
    }

    private function denyBlock(string $agent): string
    {
        return "User-agent: {$agent}\nDisallow: /\n";
    }

    private function block(string $agent, bool $denyAll): string
    {
        $lines = ['User-agent: '.$agent];

        foreach (self::PRIVATE_PATHS as $path) {
            $lines[] = 'Disallow: '.$path;
        }

        if (! $denyAll) {
            $lines[] = 'Allow: /';
        }

        return implode("\n", $lines)."\n";
    }
}
