<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's optical prescription.
 *
 * Signed-in customers may keep several and mark one as default, so the
 * configurator can prefill it on a later purchase. Guest prescriptions carry a
 * null user_id and are only reachable through the current session.
 */
class Prescription extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'is_default',
        'od_sph', 'od_cyl', 'od_axis',
        'os_sph', 'os_cyl', 'os_axis',
        'addition', 'pd', 'notes',
        'file_path', 'file_name', 'file_mime', 'source',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'od_sph' => 'float',
            'od_cyl' => 'float',
            'od_axis' => 'integer',
            'os_sph' => 'float',
            'os_cyl' => 'float',
            'os_axis' => 'integer',
            'addition' => 'float',
            'pd' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasFile(): bool
    {
        return filled($this->file_path);
    }

    /** Short human label used when listing saved prescriptions. */
    public function label(): string
    {
        $right = $this->formatDiopter($this->od_sph);
        $left = $this->formatDiopter($this->os_sph);

        return 'OD '.$right.' / OS '.$left.($this->is_default ? ' — پیش‌فرض' : '');
    }

    /**
     * Snapshot consumed by the configurator, the cart and the order item.
     *
     * @return array{
     *     with_prescription: bool,
     *     od: array{sph: ?float, cyl: ?float, axis: ?int},
     *     os: array{sph: ?float, cyl: ?float, axis: ?int},
     *     addition: ?float,
     *     pd: ?float,
     *     notes: ?string,
     *     file_name: ?string,
     *     has_file: bool,
     *     prescription_id: ?int,
     *     saved: bool
     * }
     */
    public function toSnapshot(): array
    {
        return [
            'with_prescription' => true,
            'od' => ['sph' => $this->od_sph, 'cyl' => $this->od_cyl, 'axis' => $this->od_axis],
            'os' => ['sph' => $this->os_sph, 'cyl' => $this->os_cyl, 'axis' => $this->os_axis],
            'addition' => $this->addition,
            'pd' => $this->pd,
            'notes' => $this->notes,
            'file_name' => $this->file_name,
            'has_file' => $this->hasFile(),
            'prescription_id' => $this->id,
            'saved' => $this->user_id !== null,
        ];
    }

    public static function formatDiopter(?float $value): string
    {
        if ($value === null) {
            return '—';
        }

        return ($value > 0 ? '+' : '').rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
