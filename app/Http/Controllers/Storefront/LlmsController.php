<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Seo\LlmsTxtBuilder;
use Illuminate\Http\Response;

/**
 * /llms.txt and /llms-full.txt: factual, machine-readable summaries generated
 * from public records. The admin can disable both from the SEO settings.
 */
class LlmsController extends Controller
{
    public function index(LlmsTxtBuilder $builder): Response
    {
        abort_unless($this->enabled(), 404);

        return $this->text($builder->concise());
    }

    public function full(LlmsTxtBuilder $builder): Response
    {
        abort_unless($this->enabled(), 404);

        return $this->text($builder->full());
    }

    private function enabled(): bool
    {
        return (bool) StoreSetting::get('llms_enabled', true);
    }

    private function text(string $body): Response
    {
        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
