<?php

namespace App\Support;

/**
 * Turns a pasted video link into an embeddable player URL.
 *
 * Only YouTube and Vimeo are recognised; the HTML sanitiser allows iframes
 * from the same hosts, so an administrator can paste a normal watch/short
 * link and get a working player.
 */
class Embed
{
    public static function videoUrl(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{6,})~i', $url, $matches)) {
            return 'https://www.youtube-nocookie.com/embed/'.$matches[1];
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~i', $url, $matches)) {
            return 'https://player.vimeo.com/video/'.$matches[1];
        }

        return null;
    }
}
