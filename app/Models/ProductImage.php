<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'path', 'alt', 'position', 'is_primary',
    ];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Resolve the public URL. A missing uploaded file falls back to the neutral
     * placeholder instead of rendering a broken image on the storefront.
     */
    public function url(): string
    {
        if (Str::startsWith($this->path, ['http://', 'https://', '/'])) {
            return $this->path;
        }

        if (file_exists(public_path('storage/'.$this->path))) {
            return asset('storage/'.$this->path);
        }

        // `php artisan storage:link` is easy to miss on a Windows/XAMPP install,
        // and then every upload stays invisible even though the file is on
        // disk. Serve it through the media route instead of a placeholder.
        if (Storage::disk('public')->exists($this->path)) {
            return route('media.product', ['path' => basename($this->path)]);
        }

        return asset('images/placeholder-product.svg');
    }
}
