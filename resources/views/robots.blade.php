User-agent: *
@foreach ($disallowedPaths as $path)
Disallow: {{ $path }}
@endforeach

Sitemap: {{ $sitemapUrl }}
