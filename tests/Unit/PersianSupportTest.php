<?php

namespace Tests\Unit;

use App\Support\Persian;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PersianSupportTest extends TestCase
{
    /**
     * Typing Persian on different keyboards produces visually identical strings
     * with different code points. Normalisation must fold them all.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function spellingVariants(): array
    {
        return [
            'arabic yeh' => ['علي', 'علی'],
            'arabic kaf' => ['كتاب', 'کتاب'],
            'arabic heh' => ['مدرسه‌ة', 'مدرسهه'],
            'tatweel' => ['عيـنك', 'عینک'],
            'diacritics' => ['عَینَک', 'عینک'],
            // Invisible joiners are dropped, joining the two halves: the search
            // haystack compares the same way, so both spellings still match.
            'zero width non-joiner' => ["عینک\u{200C}طبی", 'عینکطبی'],
        ];
    }

    #[DataProvider('spellingVariants')]
    public function test_it_folds_arabic_spelling_variants(string $input, string $expected): void
    {
        $this->assertSame($expected, Persian::normalize($input));
    }

    public function test_it_converts_arabic_indic_digits_to_latin(): void
    {
        $this->assertSame('09121234567', Persian::latinDigits('۰۹۱۲۱۲۳۴۵۶۷'));
        $this->assertSame('2024', Persian::latinDigits('٢٠٢٤'));
    }

    public function test_it_renders_latin_digits_as_persian(): void
    {
        $this->assertSame('۰۹۱۲', Persian::digits('0912'));
        $this->assertSame('۱۲۳', Persian::digits(123));
    }

    /** @return array<string, array{0: string, 1: bool}> */
    public static function mobileNumbers(): array
    {
        return [
            'persian digits' => ['۰۹۱۲۱۲۳۴۵۶۷', true],
            'latin digits' => ['09121234567', true],
            'spaces and dashes' => ['0912 123 4567', true],
            'plus 98 prefix' => ['+989121234567', true],
            'wrong prefix' => ['08121234567', false],
            'too short' => ['091212345', false],
            'landline' => ['0212345678', false],
            'letters' => ['0912abc4567', false],
        ];
    }

    #[DataProvider('mobileNumbers')]
    public function test_it_validates_iranian_mobile_numbers(string $input, bool $expected): void
    {
        $this->assertSame($expected, Persian::isValidMobile($input));
    }

    public function test_it_normalises_mobile_numbers_to_a_canonical_form(): void
    {
        $this->assertSame('09121234567', Persian::normalizePhone('+98 912 123 4567'));
        $this->assertSame('09121234567', Persian::normalizePhone('۰۹۱۲۱۲۳۴۵۶۷'));
        $this->assertSame('09121234567', Persian::normalizePhone('00989121234567'));
    }

    public function test_it_validates_iranian_postal_codes(): void
    {
        $this->assertTrue(Persian::isValidPostalCode('3610000000'));
        $this->assertTrue(Persian::isValidPostalCode('۳۶۱۰۰۰۰۰۰۰'));
        $this->assertFalse(Persian::isValidPostalCode('361000000'));
        $this->assertFalse(Persian::isValidPostalCode('36100000001'));
    }

    public function test_it_tokenises_for_search_indexing(): void
    {
        $tokens = Persian::tokens('عینک آفتابی خلبانی');

        $this->assertContains('عینک', $tokens);
        $this->assertContains('خلبانی', $tokens);
    }

    public function test_tokens_split_on_punctuation_and_lowercase(): void
    {
        $this->assertSame(['ray', 'ban', 'aviator'], Persian::tokens('Ray-Ban AVIATOR'));

        // Repeated words collapse so the haystack is not padded with duplicates.
        $this->assertSame(['عینک'], Persian::tokens('عینک عینک'));
    }

    public function test_tokens_of_blank_input_are_empty(): void
    {
        $this->assertSame([], Persian::tokens('   '));
    }
}
