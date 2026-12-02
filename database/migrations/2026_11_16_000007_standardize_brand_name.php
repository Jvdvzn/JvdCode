<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Standardises the public brand name to `AK_optic`.
 *
 * Only exact display variants are replaced, and only in owner-editable content
 * fields — never in e-mail addresses, domains, package names or code
 * identifiers such as `admin@akoptic.test`.
 */
return new class extends Migration
{
    private const VARIANTS = ['AK Optic', 'Ak Optic', 'AK OPTIC', 'AK-Optic', 'ای‌کی اوپتیک'];

    public function up(): void
    {
        foreach (['store_name', 'store_name_fa'] as $key) {
            $row = DB::table('store_settings')->where('key', $key)->first();

            if ($row !== null && (in_array($row->value, self::VARIANTS, true) || $row->value === 'Laravel')) {
                DB::table('store_settings')->where('key', $key)->update(['value' => 'AK_optic', 'updated_at' => now()]);
            }
        }

        $this->rewrite('pages', ['body']);
        $this->rewrite('banners', ['title', 'subtitle', 'body']);
        $this->rewrite('announcement_messages', ['text']);
        $this->rewrite('homepage_sections', ['title', 'subtitle', 'body']);
        $this->rewrite('faqs', ['question', 'answer']);
    }

    /**
     * Content edits are not reverted automatically: a page may legitimately
     * mention AK_optic after the migration.
     */
    public function down(): void
    {
        DB::table('store_settings')
            ->where('key', 'store_name')
            ->where('value', 'AK_optic')
            ->update(['value' => 'AK Optic', 'updated_at' => now()]);
    }

    /** @param  array<int, string>  $columns */
    private function rewrite(string $table, array $columns): void
    {
        if (! DB::getSchemaBuilder()->hasTable($table)) {
            return;
        }

        foreach (DB::table($table)->get() as $row) {
            $updates = [];

            foreach ($columns as $column) {
                if (! isset($row->{$column}) || ! is_string($row->{$column})) {
                    continue;
                }

                $value = str_replace(self::VARIANTS, 'AK_optic', $row->{$column});

                if ($value !== $row->{$column}) {
                    $updates[$column] = $value;
                }
            }

            if ($updates !== []) {
                DB::table($table)->where('id', $row->id)->update($updates);
            }
        }
    }
};
