<?php

namespace App\Seo;

use App\Models\SeoEntry;

/**
 * Everything a page needs to render its SEO head, plus the structured data
 * that describes it.
 */
class SeoData
{
    public function __construct(
        public string $key = '',
        public string $title = '',
        public string $description = '',
        public string $canonical = '',
        public bool $robotsIndex = true,
        public bool $robotsFollow = true,
        public ?string $ogTitle = null,
        public ?string $ogDescription = null,
        public ?string $ogImage = null,
        public string $ogType = 'website',
        public string $twitterCard = 'summary_large_image',
        public ?string $schemaType = null,
        public array $breadcrumbs = [],
        public array $structuredData = [],
    ) {}

    public function robots(): string
    {
        return ($this->robotsIndex ? 'index' : 'noindex').','.($this->robotsFollow ? 'follow' : 'nofollow');
    }

    /** An administrator override wins over the computed defaults. */
    public function applyOverride(SeoEntry $entry): void
    {
        $this->title = $this->firstFilled($entry->title, $this->title);
        $this->description = $this->firstFilled($entry->description, $this->description);

        if (filled($entry->canonical)) {
            $this->canonical = $entry->canonical;
        }

        $this->robotsIndex = $entry->robots_index;
        $this->robotsFollow = $entry->robots_follow;
        $this->ogTitle = $this->firstFilled($entry->og_title, $this->ogTitle);
        $this->ogDescription = $this->firstFilled($entry->og_description, $this->ogDescription);
        $this->ogImage = $this->firstFilled($entry->og_image, $this->ogImage);
        $this->twitterCard = $this->firstFilled($entry->twitter_card, $this->twitterCard);

        if (filled($entry->schema_type)) {
            $this->schemaType = $entry->schema_type;
        }
    }

    /** @return array<int, array{name: string, url: string}> */
    public function breadcrumbList(): array
    {
        return $this->breadcrumbs;
    }

    private function firstFilled(?string $candidate, ?string $fallback): string
    {
        return filled($candidate) ? (string) $candidate : (string) $fallback;
    }
}
