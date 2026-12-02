<?php

namespace App\Models;

use App\Enums\LensOptionCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * A selectable lens type, material or coating.
 *
 * Prices are per pair of lenses, in Toman. The type decides which prescription
 * fields are mandatory (a progressive lens needs SPH/CYL/AXIS, ADD and PD,
 * while a blue-light filter may be bought plano).
 */
class LensOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'category', 'name', 'slug', 'description', 'price',
        'requires_prescription', 'requires_add', 'is_active', 'position',
    ];

    protected function casts(): array
    {
        return [
            'category' => LensOptionCategory::class,
            'price' => 'integer',
            'requires_prescription' => 'boolean',
            'requires_add' => 'boolean',
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfCategory(Builder $query, LensOptionCategory $category): Builder
    {
        return $query->where('category', $category->value);
    }

    public function isType(): bool
    {
        return $this->category === LensOptionCategory::Type;
    }

    public function isMaterial(): bool
    {
        return $this->category === LensOptionCategory::Material;
    }

    public function isCoating(): bool
    {
        return $this->category === LensOptionCategory::Coating;
    }

    /** @return Collection<int, self> */
    public static function activeOfCategory(LensOptionCategory $category): Collection
    {
        return static::query()
            ->active()
            ->ofCategory($category)
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }
}
