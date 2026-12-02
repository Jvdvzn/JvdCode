<?php

namespace App\Console\Commands;

use App\Services\Assistant\SmartAssistant;
use Illuminate\Console\Command;

/**
 * Developer entry point for the Smart AI Assistant.
 *
 * The assistant is channel-agnostic; this command lets a developer verify the
 * connection and the grounding context from the console without opening the
 * dashboard.
 */
class AskAssistant extends Command
{
    protected $signature = 'assistant:ask
        {message : The customer message to answer}
        {--context : Print the full system prompt and grounding context}';

    protected $description = 'Ask the Smart AI Assistant and print its answer';

    public function handle(SmartAssistant $assistant): int
    {
        if (! $assistant->isEnabled()) {
            $this->error('The assistant is disabled or has no API key. Configure it in Admin -> Smart Assistant.');

            return self::FAILURE;
        }

        if ($this->option('context')) {
            $this->line($assistant->systemPrompt((string) $this->argument('message')));
            $this->newLine();
        }

        $reply = $assistant->reply((string) $this->argument('message'), [], (string) $this->argument('message'));

        if ($reply === null) {
            $this->warn('No answer: the provider failed, or the model requested a human handoff.');

            return self::FAILURE;
        }

        $this->line($reply);

        return self::SUCCESS;
    }
}
