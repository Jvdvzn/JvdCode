<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssistantChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'message' => [
                'required',
                'string',
                'min:2',
                'max:'.(int) config('assistant.public.message_max_length', 1000),
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['message' => 'متن پیام'];
    }

    /**
     * Chat input is plain text: tags are stripped before validation so the
     * model never receives markup, and control characters cannot smuggle
     * hidden content into the prompt.
     */
    protected function prepareForValidation(): void
    {
        $message = $this->input('message');

        if (! is_string($message)) {
            return;
        }

        $message = strip_tags($message);
        $message = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $message) ?? $message;
        $message = preg_replace('/\s+/u', ' ', $message) ?? $message;

        $this->merge(['message' => trim($message)]);
    }
}
