<?php

namespace App\Console\Commands;

use App\Seo\LinkReport;
use App\Seo\RobotsTxtBuilder;
use DOMDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Crawls the public sitemap, records broken URLs and finds pages that no other
 * public page links to. The result is stored as a JSON report for the admin
 * readiness dashboard.
 *
 * This is a heuristic internal-link audit, not a Google ranking measurement.
 */
class CheckSeoLinks extends Command
{
    protected $signature = 'seo:check-links {--limit=120 : Maximum pages to crawl}';

    protected $description = 'Crawl public sitemap URLs and store a broken/orphan internal-link report';

    public function handle(LinkReport $reports): int
    {
        $limit = max(1, min(500, (int) $this->option('limit')));
        $sitemapUrl = route('sitemap');

        try {
            $sitemap = Http::timeout(20)->accept('application/xml')->get($sitemapUrl);
        } catch (Throwable $exception) {
            $this->error('Could not fetch the sitemap: '.$exception->getMessage());

            return self::FAILURE;
        }

        if ($sitemap->failed()) {
            $this->error('Sitemap responded with HTTP '.$sitemap->status());

            return self::FAILURE;
        }

        $urls = $this->extractLocations($sitemap->body());

        if ($urls === []) {
            $this->error('The sitemap contains no URLs.');

            return self::FAILURE;
        }

        $urls = array_slice($urls, 0, $limit);
        $known = array_fill_keys(array_map(fn (string $url) => $this->normalize($url), $urls), true);

        $inbound = [];
        $unlisted = [];
        $broken = [];
        $visited = 0;

        $baseHost = parse_url(url('/'), PHP_URL_HOST);

        foreach ($urls as $url) {
            try {
                $response = Http::timeout(20)->withHeaders(['Accept' => 'text/html'])->get($url);
            } catch (Throwable $exception) {
                $broken[] = ['url' => $url, 'status' => 0, 'reason' => 'request failed'];
                $this->warn('Failed: '.$url);

                continue;
            }

            if ($response->failed()) {
                $broken[] = ['url' => $url, 'status' => $response->status(), 'reason' => 'HTTP error'];
                $this->warn('Broken: '.$url.' ('.$response->status().')');

                continue;
            }

            $visited++;
            $source = $this->normalize($url);

            preg_match_all('~<a\b[^>]*href\s*=\s*["\']([^"\']+)["\']~i', $response->body(), $matches);

            foreach (array_unique($matches[1] ?? []) as $href) {
                $target = $this->absolute($href, $url);

                if ($target === null || parse_url($target, PHP_URL_HOST) !== $baseHost) {
                    continue;
                }

                $normalized = $this->normalize($target);

                if ($normalized === $source) {
                    continue;
                }

                $inbound[$normalized][$source] = true;

                if (! isset($known[$normalized]) && ! $this->isPrivatePath($normalized)) {
                    $unlisted[$normalized] = true;
                }
            }
        }

        $orphans = [];

        foreach ($known as $page => $_) {
            if (empty($inbound[$page]) && $page !== $this->normalize(route('home'))) {
                $orphans[] = $page;
            }
        }

        sort($orphans);
        $unlistedUrls = array_keys($unlisted);
        sort($unlistedUrls);

        $report = [
            'generated_at' => now()->toIso8601String(),
            'sitemap' => $sitemapUrl,
            'pages' => count($urls),
            'visited' => $visited,
            'broken' => array_values($broken),
            'orphans' => $orphans,
            'unlisted_internal_links' => $unlistedUrls,
            'inbound_counts' => array_map(fn (array $sources) => count($sources), $inbound),
        ];

        $reports->store($report);

        $this->info("Crawled {$visited} page(s): ".count($broken).' broken, '.count($orphans).' orphan(s).');

        return self::SUCCESS;
    }

    /** @return array<int, string> */
    private function extractLocations(string $xml): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            return [];
        }

        $locations = [];

        foreach ($document->getElementsByTagName('loc') as $node) {
            $value = trim($node->textContent);

            if ($value !== '') {
                $locations[] = $value;
            }
        }

        return array_values(array_unique($locations));
    }

    private function absolute(string $href, string $base): ?string
    {
        $href = trim(html_entity_decode($href));

        if ($href === '' || str_starts_with($href, '#') || preg_match('~^(mailto:|tel:|javascript:)~i', $href)) {
            return null;
        }

        if (preg_match('~^https?://~i', $href)) {
            return $href;
        }

        $parts = parse_url($base);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        return $origin.'/'.ltrim($href, '/');
    }

    private function normalize(string $url): string
    {
        $parts = parse_url($url);

        if ($parts === false) {
            return $url;
        }

        $path = $parts['path'] ?? '/';
        $path = $path === '' ? '/' : $path;
        $path = rtrim($path, '/') === '' ? '/' : rtrim($path, '/');

        return $path.(isset($parts['query']) ? '?'.$parts['query'] : '');
    }

    private function isPrivatePath(string $path): bool
    {
        foreach (RobotsTxtBuilder::PRIVATE_PATHS as $private) {
            if ($path === $private || str_starts_with($path, $private.'/') || str_starts_with($path, $private.'?')) {
                return true;
            }
        }

        return str_starts_with($path, '/build/') || str_starts_with($path, '/storage/') || str_starts_with($path, '/images/');
    }
}
