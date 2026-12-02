<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Seo\RobotsTxtBuilder;
use Illuminate\Http\Response;

/**
 * robots.txt is generated instead of served as a static file because the
 * sitemap directive must be an absolute URL, and the crawler policy is
 * editable from the admin panel.
 */
class RobotsController extends Controller
{
    public function __invoke(RobotsTxtBuilder $robots): Response
    {
        return response($robots->build(route('sitemap')), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
