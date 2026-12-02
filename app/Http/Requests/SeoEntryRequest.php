<?php

namespace App\Http\Requests;

use App\Models\SeoEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SeoEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', SeoEntry::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:320'],
            'canonical' => ['nullable', 'url', 'max:255'],
            'og_title' => ['nullable', 'string', 'max:120'],
            'og_description' => ['nullable', 'string', 'max:320'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'twitter_card' => ['nullable', Rule::in(['summary', 'summary_large_image'])],
            'schema_type' => ['nullable', Rule::in(['Article', 'BlogPosting', 'NewsArticle', 'WebPage', 'Product'])],
            'focus_keyword' => ['nullable', 'string', 'max:80'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'title' => 'عنوان سئو',
            'description' => 'توضیح متا',
            'canonical' => 'نشانی کنونیکال',
            'focus_keyword' => 'کلمه کلیدی تمرکز',
        ];
    }
}
