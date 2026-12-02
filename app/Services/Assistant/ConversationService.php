<?php

namespace App\Services\Assistant;

use App\Models\AssistantConversation;
use App\Models\AssistantMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Visitor identity and conversation persistence for the public widget.
 *
 * The visitor token is a 48-character random string kept in an encrypted,
 * HttpOnly, SameSite=Lax cookie. Only its hash is stored, so there is no
 * enumerable conversation id in any URL and one visitor can never reach
 * another visitor's messages.
 */
class ConversationService
{
    public const COOKIE = 'ak_assistant_visitor';

    private const COOKIE_MINUTES = 60 * 24 * 365;

    public function current(Request $request): ?AssistantConversation
    {
        $token = $this->existingToken($request);

        if ($token === null) {
            return null;
        }

        return AssistantConversation::query()
            ->where('visitor_hash', $this->hash($token))
            ->first();
    }

    /** Find or create the conversation and make sure the cookie is present. */
    public function forVisitor(Request $request): AssistantConversation
    {
        $token = $this->existingToken($request);

        if ($token === null) {
            $token = Str::random(48);
            Cookie::queue(cookie(
                self::COOKIE,
                $token,
                self::COOKIE_MINUTES,
                '/',
                null,
                $request->isSecure(),
                true,
                false,
                'lax',
            ));
        }

        $conversation = AssistantConversation::firstOrCreate(
            ['visitor_hash' => $this->hash($token)],
            ['user_id' => $request->user()?->id],
        );

        if ($conversation->user_id === null && $request->user() !== null) {
            $conversation->forceFill(['user_id' => $request->user()->id])->save();
        }

        return $conversation;
    }

    /**
     * Recent turns in the shape the chat-completions API expects.
     *
     * @return array<int, array{role: string, content: string}>
     */
    public function historyForModel(AssistantConversation $conversation, int $limit): array
    {
        return $conversation->recentMessages($limit)
            ->map(fn (AssistantMessage $message) => [
                'role' => $message->role === AssistantMessage::ROLE_USER ? 'user' : 'assistant',
                'content' => (string) $message->body,
            ])
            ->all();
    }

    /**
     * History for the browser (own conversation only).
     *
     * @return array<int, array{role: string, body: string, at: string|null}>
     */
    public function historyForClient(AssistantConversation $conversation, int $limit): array
    {
        return $conversation->recentMessages($limit)
            ->map(fn (AssistantMessage $message) => [
                'role' => $message->role,
                'body' => (string) $message->body,
                'at' => $message->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    public function record(AssistantConversation $conversation, string $question, string $reply): void
    {
        DB::transaction(function () use ($conversation, $question, $reply): void {
            $conversation->messages()->create([
                'role' => AssistantMessage::ROLE_USER,
                'body' => $question,
            ]);

            $conversation->messages()->create([
                'role' => AssistantMessage::ROLE_ASSISTANT,
                'body' => $reply,
            ]);

            $conversation->forceFill([
                'message_count' => (int) $conversation->message_count + 2,
                'last_message_at' => Carbon::now(),
            ])->save();
        });
    }

    public function clear(AssistantConversation $conversation): void
    {
        DB::transaction(function () use ($conversation): void {
            $conversation->messages()->delete();
            $conversation->forceFill([
                'message_count' => 0,
                'last_message_at' => null,
            ])->save();
        });
    }

    private function existingToken(Request $request): ?string
    {
        $token = $request->cookie(self::COOKIE);

        if (! is_string($token) || strlen($token) < 32) {
            return null;
        }

        return $token;
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
