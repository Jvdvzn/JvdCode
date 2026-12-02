<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A genuine FAQ entry attached to a page, product, category or article.
 *
 * The polymorphic target decides where the answer is visible; FAQPage JSON-LD
 * is only emitted for FAQs that are actually rendered on that page.
 */
class Faq extends Model
{
    use HasFactory;

    protected $fillable = [
        'page_id', 'faqable_type', 'faqable_id', 'question', 'answer', 'position', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'position' => 'integer'];
    }

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /** @return MorphTo<Model, $this> */
    public function faqable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('position');
    }

    public function scopeForModel(Builder $query, Model $model): Builder
    {
        return $query
            ->where('faqable_type', $model->getMorphClass())
            ->where('faqable_id', $model->getKey())
            ->where('is_active', true)
            ->orderBy('position');
    }
}
