<?php

namespace App\Http\Requests;

use App\Models\ContactMessage;
use App\Support\Persian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:120'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            // Honeypot: real visitors never see this field.
            'website' => ['nullable', 'string', 'max:200'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'نام',
            'email' => 'ایمیل',
            'phone' => 'تلفن',
            'subject' => 'موضوع',
            'message' => 'متن پیام',
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (blank($this->input('email')) && blank($this->input('phone'))) {
                    $validator->errors()->add('email', 'برای پاسخگویی، ایمیل یا شماره تماس را وارد کنید.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'email' => is_string($this->input('email')) ? trim($this->input('email')) : $this->input('email'),
            'subject' => is_string($this->input('subject')) ? trim($this->input('subject')) : $this->input('subject'),
            'message' => is_string($this->input('message')) ? trim($this->input('message')) : $this->input('message'),
            'phone' => is_string($phone) && $phone !== '' ? Persian::normalizePhone($phone) : $phone,
        ]);
    }

    public function contactMessage(): ContactMessage
    {
        return new ContactMessage($this->safe()->except(['website']));
    }
}
