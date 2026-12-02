<?php

namespace App\Http\Requests;

use App\Models\Article;
use App\Support\ArticleTemplates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation and authorisation for creating or updating an article.
 *
 * The SEO block is optional by design: the editor's completeness report is
 * advisory and must not block publishing.
 */
class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $article = $this->route('article');
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        return $article instanceof Article
            ? $user->can('update', $article)
            : $user->can('create', Article::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $article = $this->route('article');
        $articleId = $article instanceof Article ? $article->id : null;

        return [
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:190', Rule::unique('articles', 'slug')->ignore($articleId)],
            'article_category_id' => ['nullable', 'integer', 'exists:article_categories,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:200000'],
            'sections' => ['nullable', 'string', 'max:100000'],
            'featured_image' => ['nullable', 'string', 'max:500'],
            'featured_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'template' => ['nullable', Rule::in(ArticleTemplates::names())],
            'status' => ['required', Rule::in([Article::STATUS_DRAFT, Article::STATUS_PUBLISHED, Article::STATUS_SCHEDULED])],
            'published_at' => ['nullable', 'date', 'required_if:status,'.Article::STATUS_SCHEDULED],
            'is_featured' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'string', 'max:500'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'seo_canonical' => ['nullable', 'url', 'max:255'],
            'seo_og_image' => ['nullable', 'string', 'max:500'],
            'seo_schema_type' => ['nullable', Rule::in(['Article', 'BlogPosting', 'NewsArticle'])],
            'seo_focus_keyword' => ['nullable', 'string', 'max:80'],
            'references' => ['nullable', 'string', 'max:4000'],
            'seo_og_title' => ['nullable', 'string', 'max:120'],
            'seo_og_description' => ['nullable', 'string', 'max:320'],
            'seo_twitter_card' => ['nullable', Rule::in(['summary', 'summary_large_image'])],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'title' => 'عنوان',
            'slug' => 'نشانی',
            'status' => 'وضعیت',
            'published_at' => 'تاریخ انتشار',
            'featured_image_file' => 'تصویر شاخص',
            'seo_title' => 'عنوان سئو',
            'seo_description' => 'توضیح متا',
            'seo_canonical' => 'نشانی کنونیکال',
        ];
    }
}
