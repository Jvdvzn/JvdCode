<?php

namespace App\Console\Commands;

use App\Models\AssistantConversation;
use App\Models\AssistantMessage;
use Illuminate\Console\Command;

/**
 * Retention for public assistant conversations.
 *
 * The admin test console stores nothing; only visitor threads are persisted,
 * and only for the configured window.
 */
class PruneAssistantConversations extends Command
{
    protected $signature = 'assistant:prune-conversations {--days= : Override the configured retention window}';

    protected $description = 'Delete public assistant conversations older than the retention window';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('assistant.public.retention_days', 30));

        if ($days < 1) {
            $this->error('Retention must be at least one day.');

            return self::FAILURE;
        }

        $conversationIds = AssistantConversation::query()->stale($days)->pluck('id');

        if ($conversationIds->isNotEmpty()) {
            // Delete messages explicitly so the retention guarantee does not
            // depend on the driver's foreign-key pragma.
            AssistantMessage::query()->whereIn('conversation_id', $conversationIds)->delete();
            AssistantConversation::query()->whereIn('id', $conversationIds)->delete();
        }

        $deleted = $conversationIds->count();

        $this->info("Deleted {$deleted} assistant conversation(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
