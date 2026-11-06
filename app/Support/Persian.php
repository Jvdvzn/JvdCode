<?php

namespace App\Support;

/**
 * Persian/Arabic text utilities.
 *
 * Persian is written with several interchangeable code points: Arabic yeh and
 * kaf appear in legacy content, Arabic-Indic digits sit alongside Latin ones,
 * and zero-width joiners accumulate from copy/paste. Search and comparison
 * must normalise all of this or queries silently miss.
 */
class Persian
{
    /** Arabic yeh (ي) and alef maksura (ى) → Persian yeh (ی). */
    private const YEH_MAP = ['ي' => 'ی', 'ى' => 'ی', 'ئ' => 'ی'];

    /** Arabic kaf (ك) → Persian kaf (ک). */
    private const KAF_MAP = ['ك' => 'ک'];

    /** Teh marbuta (ة) and other common substitutions → ه. */
    private const HEH_MAP = ['ة' => 'ه', 'ۀ' => 'ه', 'ہ' => 'ه'];

    /** Alef variants (أ إ آ ٱ) → plain alef (ا). */
    private const ALEF_MAP = ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا'];

    /**
     * Diacritics that carry no search meaning, expressed as a PCRE2
     * character class. PCRE2 requires \x{...} — \u escapes are not
     * supported and would fail to compile.
     */
    private const DIACRITICS_CLASS = '[\x{064B}\x{064C}\x{064D}\x{064E}\x{064F}'
        .'\x{0650}\x{0651}\x{0652}\x{0653}\x{0654}'
        .'\x{0655}\x{0656}\x{0657}\x{0658}\x{0670}]';

    /** Invisible characters that break token matching. */
    private const INVISIBLES = [
        "\u{200B}", // zero width space
        "\u{200C}", // zero width non-joiner (used in Persian)
        "\u{200D}", // zero width joiner
        "\u{200E}", // left-to-right mark
        "\u{200F}", // right-to-left mark
        "\u{FEFF}", // byte order mark
        "\u{00A0}", // non-breaking space
        "\u{200A}", // hair space
        "\u{202A}\u{202C}", // embedding / pop directional formatting
    ];

    /** Arabic-Indic (۰-۹) and extended Arabic-Indic (٠-٩) digits → Latin. */
    private const PERSIAN_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    private const ARABIC_DIGITS = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

    /**
     * Fold a string to a canonical Persian form for indexing and matching.
     * Idempotent: normalising twice yields the same result.
     */
    public static function normalize(string $value): string
    {
        $value = strtr($value, self::YEH_MAP);
        $value = strtr($value, self::KAF_MAP);
        $value = strtr($value, self::HEH_MAP);
        $value = strtr($value, self::ALEF_MAP);

        // Strip tatweel (ـ) — decorative elongation.
        $value = str_replace("\u{0640}", '', $value);

        // Strip diacritics.
        $value = preg_replace('/'.self::DIACRITICS_CLASS.'/u', '', $value) ?? $value;

        // Remove invisible characters entirely.
        $value = str_replace(self::INVISIBLES, '', $value);

        // Persian and Arabic-Indic digits → Latin so "۵۲" matches "52".
        $value = str_replace(self::PERSIAN_DIGITS, ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], $value);
        $value = str_replace(self::ARABIC_DIGITS, ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], $value);

        // Latin digits → Persian, so the canonical index is Persian-first.
        $value = str_replace(
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            self::PERSIAN_DIGITS,
            $value
        );

        // Collapse whitespace and trim.
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim(mb_strtolower($value));
    }

    /** True when the string contains Persian/Arabic script. */
    public static function containsPersian(string $value): bool
    {
        return (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $value);
    }

    /** Convert any digit style to Persian digits for display. */
    public static function digits(string|int|float $value): string
    {
        $value = (string) $value;

        $value = str_replace(
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            self::PERSIAN_DIGITS,
            $value
        );

        return str_replace(self::ARABIC_DIGITS, self::PERSIAN_DIGITS, $value);
    }

    /** Convert any digit style to Latin digits (for machine-facing output). */
    public static function latinDigits(string|int|float $value): string
    {
        $value = str_replace(self::PERSIAN_DIGITS, ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], (string) $value);

        return str_replace(self::ARABIC_DIGITS, ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], $value);
    }

    /** Normalised form of a phone number, keeping digits only. */
    public static function normalizePhone(string $phone): string
    {
        $digits = self::latinDigits($phone);
        $digits = preg_replace('/\D+/', '', $digits) ?? '';

        // 0098… and +98… → 09…
        if (str_starts_with($digits, '0098')) {
            $digits = '0'.substr($digits, 4);
        } elseif (str_starts_with($digits, '98') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        } elseif (str_starts_with($digits, '9') && strlen($digits) === 10) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    /**
     * Iranian mobile numbers: 09xxxxxxxxx (11 digits).
     * Landlines are intentionally not accepted for account registration.
     */
    public static function isValidMobile(string $phone): bool
    {
        $normalized = self::normalizePhone($phone);

        return (bool) preg_match('/^09\d{9}$/', $normalized);
    }

    /** Validate an Iranian postal code (10 digits, not all identical). */
    public static function isValidPostalCode(string $code): bool
    {
        $digits = self::latinDigits($code);
        $digits = preg_replace('/\D+/', '', $digits) ?? '';

        if (! preg_match('/^\d{10}$/', $digits)) {
            return false;
        }

        return strlen(count_chars($digits, 3)) > 1;
    }

    /**
     * Split a query into normalised tokens for AND-matching.
     *
     * @return array<int, string>
     */
    public static function tokens(string $query): array
    {
        $normalized = self::normalize($query);

        if ($normalized === '') {
            return [];
        }

        // Split on whitespace and punctuation, keeping Persian word chars.
        $parts = preg_split('/[^\p{L}\p{N}]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique($parts ?: []));
    }

    /**
     * Highlight matches in a snippet for search result display.
     * Returns HTML-safe output: the input is escaped first, then wrapped.
     *
     * @return array{0: string, 1: bool} [html, didMatch]
     */
    public static function highlight(string $text, string $query): array
    {
        $escaped = e($text);
        $tokens = self::tokens($query);

        if ($tokens === []) {
            return [$escaped, false];
        }

        $matched = false;
        foreach ($tokens as $token) {
            $pattern = '/('.preg_quote($token, '/').')/iu';
            if (preg_match($pattern, self::normalize($text)) || preg_match($pattern, $text)) {
                $matched = true;
            }
            $escaped = preg_replace(
                $pattern,
                '<mark class="bg-bronze-wash text-ink rounded-xs px-0.5">$1</mark>',
                $escaped
            ) ?? $escaped;
        }

        return [$escaped, $matched];
    }
}
