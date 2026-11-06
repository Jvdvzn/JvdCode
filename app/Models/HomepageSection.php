<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Configurable homepage block (editorial story, trust row, collection promo…).
 * Resolved by key so reordering never breaks the layout.
 */
class HomepageSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'key', 'title', 'subtitle', 'body', 'image', 'link',
        'cta_label', 'config', 'position', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('position');
    }

    public function config(string $key, mixed $default = null): mixed
    {
        return data_get($this->config, $key, $default);
    }

    public function imageUrl(): ?string
    {
        if ($this->image === null) {
            return null;
        }

        if (str_starts_with($this->image, ['http://', 'https://', '/'])) {
            return $this->image;
        }

        return asset('storage/'.$this->image);
    }
}
