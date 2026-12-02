<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Removes the Instagram automation module from the database.
 *
 * The AI assistant is NOT removed: its five `ai_*` settings are copied into
 * `assistant_settings` first (encrypted values are copied verbatim, so the
 * stored API key keeps working). The storefront Instagram gallery
 * (`instagram_posts`) is a content block, not part of the bot, and is kept.
 */
return new class extends Migration
{
    /** Bot tables owned by the removed Instagram module. */
    private const TABLES = [
        'instagram_messages',
        'instagram_comments',
        'instagram_automation_events',
        'instagram_flow_runs',
        'instagram_flows',
        'instagram_conversations',
        'instagram_contacts',
        'instagram_rules',
        'instagram_accounts',
        'instagram_settings',
    ];

    public function up(): void
    {
        $this->copyAssistantSettings();
        $this->dropInstagramTables();
    }

    /**
     * `down()` cannot restore the removed module; that is intentional. The
     * module code was deleted as part of the same change.
     */
    public function down(): void
    {
        //
    }

    private function copyAssistantSettings(): void
    {
        if (! Schema::hasTable('instagram_settings') || ! Schema::hasTable('assistant_settings')) {
            return;
        }

        $mapping = [
            'ai_enabled' => 'enabled',
            'ai_base_url' => 'base_url',
            'ai_model' => 'model',
            'ai_api_key' => 'api_key',
            'ai_system_prompt' => 'system_prompt',
        ];

        $rows = DB::table('instagram_settings')
            ->whereIn('key', array_keys($mapping))
            ->get();

        foreach ($rows as $row) {
            DB::table('assistant_settings')->updateOrInsert(
                ['key' => $mapping[$row->key]],
                [
                    'value' => $row->value,
                    'type' => $row->type,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        }
    }

    private function dropInstagramTables(): void
    {
        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
    }
};
