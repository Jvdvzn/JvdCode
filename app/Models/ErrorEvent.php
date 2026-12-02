<?php

namespace App\Models;

use App\Enums\ErrorSeverity;
use App\Enums\ErrorStatus;
use Database\Factories\ErrorEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * One captured error occurrence. Rows sharing a fingerprint are the same
 * defect seen repeatedly; the detail page groups them for an administrator.
 */
class ErrorEvent extends Model
{
    /** @use HasFactory<ErrorEventFactory> */
    use HasFactory;

    public const SOURCE_SERVER = 'server';

    public const SOURCE_HTTP = 'http';

    public const SOURCE_JAVASCRIPT = 'javascript';

    public const SOURCE_AUTH = 'auth';

    public const SOURCE_PAYMENT = 'payment';

    public const SOURCE_CHECKOUT = 'checkout';

    protected $fillable = [
        'public_id', 'fingerprint', 'source', 'severity', 'status',
        'exception_class', 'message', 'file', 'line', 'trace',
        'module', 'url', 'method', 'route', 'http_status',
        'user_id', 'ip', 'user_agent', 'browser', 'platform',
        'request_context', 'resolved_at', 'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'severity' => ErrorSeverity::class,
            'status' => ErrorStatus::class,
            'line' => 'integer',
            'http_status' => 'integer',
            'request_context' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $event): void {
            $event->public_id ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ErrorEventNote::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', ErrorStatus::Open->value);
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', ErrorStatus::Resolved->value);
    }

    public function scopeSeverity(Builder $query, ErrorSeverity|string $severity): Builder
    {
        return $query->where('severity', $severity instanceof ErrorSeverity ? $severity->value : $severity);
    }

    public function scopeModule(Builder $query, string $module): Builder
    {
        return $query->where('module', $module);
    }

    /** Free-text search across the fields an administrator actually scans. */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(function (Builder $inner) use ($like): void {
            $inner->where('message', 'like', $like)
                ->orWhere('exception_class', 'like', $like)
                ->orWhere('file', 'like', $like)
                ->orWhere('module', 'like', $like)
                ->orWhere('url', 'like', $like)
                ->orWhere('route', 'like', $like)
                ->orWhere('ip', 'like', $like)
                ->orWhere('public_id', 'like', $like);
        });
    }

    /** Persian label for the module bucket shown in the dashboard. */
    public function moduleLabel(): string
    {
        return self::moduleLabelFor($this->module);
    }

    public static function moduleLabelFor(string $module): string
    {
        return match ($module) {
            'orders' => 'سفارش‌ها',
            'catalog' => 'کاتالوگ محصولات',
            'checkout' => 'تسویه حساب',
            'payments', 'payment' => 'درگاه پرداخت',
            'cart' => 'سبد خرید',
            'customers' => 'مشتریان',
            'assistant' => 'دستیار هوشمند',
            'auth' => 'احراز هویت',
            'settings' => 'تنظیمات',
            'users' => 'کارکنان',
            'content' => 'محتوا',
            'coupons' => 'کدهای تخفیف',
            'reviews' => 'نظرات',
            'dashboard' => 'داشبورد',
            'storefront' => 'فروشگاه',
            'monitoring' => 'پایش خطا',
            'application', 'admin' => 'عمومی',
            default => $module,
        };
    }

    public function shortMessage(int $limit = 140): string
    {
        $message = trim(preg_replace('/\s+/u', ' ', $this->message) ?? '');

        return Str::limit($message, $limit);
    }

    public function location(): string
    {
        if ($this->file === null) {
            return '—';
        }

        $file = Str::after($this->file, base_path().DIRECTORY_SEPARATOR);

        return $this->line !== null ? $file.':'.$this->line : $file;
    }

    /** How many times this exact fingerprint has been captured. */
    public function similarCount(): int
    {
        return static::query()->where('fingerprint', $this->fingerprint)->count();
    }
}
