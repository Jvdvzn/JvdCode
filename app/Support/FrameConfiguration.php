<?php

namespace App\Support;

use App\Models\Prescription;

/**
 * Read helpers for the frame + lens + prescription snapshot stored on cart
 * lines and order items.
 *
 * The snapshot is plain JSON so an order keeps its history even when the lens
 * catalogue changes. Only presentation logic lives here.
 */
final class FrameConfiguration
{
    /**
     * @param  array<string, mixed>|null  $configuration
     */
    public static function hasLenses(?array $configuration): bool
    {
        return is_array($configuration) && data_get($configuration, 'lens.type') !== null;
    }

    /**
     * @param  array<string, mixed>|null  $configuration
     */
    public static function modeLabel(?array $configuration): string
    {
        return self::hasLenses($configuration) ? 'فریم + عدسی طبی' : 'فریم به‌تنهایی';
    }

    /**
     * Frame, lens and coating lines for a summary list.
     *
     * @param  array<string, mixed>|null  $configuration
     * @return array<int, array{label: string, value: string}>
     */
    public static function lensLines(?array $configuration): array
    {
        if (! self::hasLenses($configuration)) {
            return [];
        }

        $lines = [[
            'label' => 'نوع عدسی',
            'value' => (string) data_get($configuration, 'lens.type.name', '—'),
        ]];

        $material = data_get($configuration, 'lens.material.name');

        if (filled($material)) {
            $lines[] = ['label' => 'جنس عدسی', 'value' => (string) $material];
        }

        $coatings = collect(data_get($configuration, 'lens.coatings', []))
            ->pluck('name')
            ->filter()
            ->values();

        if ($coatings->isNotEmpty()) {
            $lines[] = ['label' => 'پوشش‌ها', 'value' => $coatings->implode('، ')];
        }

        return $lines;
    }

    /**
     * Everything shown in a compact cart line.
     *
     * @param  array<string, mixed>|null  $configuration
     * @return array<int, array{label: string, value: string}>
     */
    public static function summaryLines(?array $configuration): array
    {
        $lines = [];

        $color = data_get($configuration, 'frame.color');

        if (filled($color)) {
            $lines[] = ['label' => 'رنگ فریم', 'value' => (string) $color];
        }

        $lines = array_merge($lines, self::lensLines($configuration));

        if (self::hasPrescription($configuration)) {
            $lines[] = [
                'label' => 'نسخه',
                'value' => self::prescriptionSummary($configuration),
            ];
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>|null  $configuration
     * @return array<int, array{eye: string, sph: string, cyl: string, axis: string}>
     */
    public static function prescriptionRows(?array $configuration): array
    {
        if (! self::hasPrescription($configuration)) {
            return [];
        }

        $rows = [];

        foreach (['od' => 'راست (OD)', 'os' => 'چپ (OS)'] as $key => $label) {
            $rows[] = [
                'eye' => $label,
                'sph' => Prescription::formatDiopter((float) data_get($configuration, 'prescription.'.$key.'.sph')),
                'cyl' => Prescription::formatDiopter(
                    data_get($configuration, 'prescription.'.$key.'.cyl') !== null
                        ? (float) data_get($configuration, 'prescription.'.$key.'.cyl')
                        : null
                ),
                'axis' => data_get($configuration, 'prescription.'.$key.'.axis') !== null
                    ? Persian::digits((int) data_get($configuration, 'prescription.'.$key.'.axis'))
                    : '—',
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>|null  $configuration
     */
    public static function hasPrescription(?array $configuration): bool
    {
        return is_array($configuration)
            && (bool) data_get($configuration, 'prescription.with_prescription', false);
    }

    /**
     * One-line prescription description for cart and checkout rows.
     *
     * @param  array<string, mixed>|null  $configuration
     */
    public static function prescriptionSummary(?array $configuration): string
    {
        if (! self::hasPrescription($configuration)) {
            return 'بدون نسخه';
        }

        $right = Prescription::formatDiopter(
            data_get($configuration, 'prescription.od.sph') !== null
                ? (float) data_get($configuration, 'prescription.od.sph')
                : null
        );
        $left = Prescription::formatDiopter(
            data_get($configuration, 'prescription.os.sph') !== null
                ? (float) data_get($configuration, 'prescription.os.sph')
                : null
        );

        $parts = ['OD '.$right, 'OS '.$left];

        if (data_get($configuration, 'prescription.addition') !== null) {
            $parts[] = 'ADD '.Prescription::formatDiopter((float) data_get($configuration, 'prescription.addition'));
        }

        if (data_get($configuration, 'prescription.pd') !== null) {
            $parts[] = 'PD '.Persian::digits(rtrim(rtrim(number_format((float) data_get($configuration, 'prescription.pd'), 1, '.', ''), '0'), '.'));
        }

        return implode(' · ', $parts);
    }

    /**
     * Additional prescription metadata for the review and order views.
     *
     * @param  array<string, mixed>|null  $configuration
     * @return array{addition: ?string, pd: ?string, notes: ?string, file_name: ?string}
     */
    public static function prescriptionMeta(?array $configuration): array
    {
        return [
            'addition' => data_get($configuration, 'prescription.addition') !== null
                ? Prescription::formatDiopter((float) data_get($configuration, 'prescription.addition'))
                : null,
            'pd' => data_get($configuration, 'prescription.pd') !== null
                ? Persian::digits(rtrim(rtrim(number_format((float) data_get($configuration, 'prescription.pd'), 1, '.', ''), '0'), '.'))
                : null,
            'notes' => data_get($configuration, 'prescription.notes'),
            'file_name' => data_get($configuration, 'prescription.file_name'),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $configuration
     * @return array<int, array{label: string, amount: int}>
     */
    public static function priceLines(?array $configuration): array
    {
        if (! is_array($configuration)) {
            return [];
        }

        $lines = [[
            'label' => 'قیمت فریم',
            'amount' => (int) data_get($configuration, 'pricing.frame_unit', 0),
        ]];

        if (self::hasLenses($configuration)) {
            $lines[] = [
                'label' => 'هزینه عدسی',
                'amount' => (int) data_get($configuration, 'pricing.lens_unit', 0),
            ];
        }

        return $lines;
    }
}
