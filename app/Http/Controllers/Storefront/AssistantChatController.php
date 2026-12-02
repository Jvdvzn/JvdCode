<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssistantChatRequest;
use App\Models\AssistantSetting;
use App\Services\Assistant\ConversationService;
use App\Services\Assistant\SmartAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Public homepage assistant.
 *
 * This is a thin, rate-limited interface to the existing SmartAssistant
 * service — it reuses the same provider, model, encrypted key and grounding.
 * Each visitor only ever sees the conversation tied to their encrypted cookie.
 */
class AssistantChatController extends Controller
{
    public function __construct(private ConversationService $conversations) {}

    /** The visitor's own history (empty when they have not chatted yet). */
    public function show(Request $request): JsonResponse
    {
        abort_unless($this->publicEnabled(), 404);

        $conversation = $this->conversations->current($request);

        return response()->json([
            'ok' => true,
            'messages' => $conversation === null
                ? []
                : $this->conversations->historyForClient(
                    $conversation,
                    (int) config('assistant.public.history_for_client', 30),
                ),
        ]);
    }

    public function store(AssistantChatRequest $request, SmartAssistant $assistant): JsonResponse
    {
        abort_unless($this->publicEnabled(), 404);

        if (! $assistant->isEnabled()) {
            return response()->json([
                'ok' => false,
                'error' => 'دستیار در حال حاضر برای پاسخ‌گویی آماده نیست. لطفاً بعداً تلاش کنید.',
                'retry' => false,
            ], 503);
        }

        $conversation = $this->conversations->forVisitor($request);
        $question = (string) $request->validated('message');

        $history = $this->conversations->historyForModel(
            $conversation,
            (int) config('assistant.public.history_for_model', 6),
        );

        try {
            $reply = $assistant->reply($question, $history, $question);
        } catch (Throwable $exception) {
            // Never leak provider details or stack traces to the browser.
            Log::warning('Public assistant request failed', [
                'reason' => $exception->getMessage(),
            ]);
            $reply = null;
        }

        if ($reply === null) {
            // The failed turn is not stored, so a retry cannot duplicate it.
            return response()->json([
                'ok' => false,
                'error' => 'پاسخی دریافت نشد. لطفاً دوباره تلاش کنید یا از صفحه تماس با ما پیام بگذارید.',
                'retry' => true,
            ], 502);
        }

        $this->conversations->record($conversation, $question, $reply);

        return response()->json([
            'ok' => true,
            'reply' => $reply,
        ]);
    }

    /** Clear only this visitor's own conversation. */
    public function destroy(Request $request): JsonResponse
    {
        abort_unless($this->publicEnabled(), 404);

        $conversation = $this->conversations->current($request);

        if ($conversation !== null) {
            $this->conversations->clear($conversation);
        }

        return response()->json(['ok' => true]);
    }

    private function publicEnabled(): bool
    {
        return (bool) AssistantSetting::get('public_enabled', false);
    }
}
