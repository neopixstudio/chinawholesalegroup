<?php

namespace App\Http\Requests;

use App\Support\Chatbot\ChatbotSettings;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * A visitor's chat message plus the last few turns the browser kept, optionally with one image
 * (sent as a form; the history then comes as JSON text). The image is not stored.
 */
class ChatbotMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('history'))) {
            $this->merge(['history' => json_decode($this->input('history'), true) ?? 'invalid']);
        }
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'message' => ['nullable', 'required_without:image', 'string', 'max:'.config('chatbot.message_max')],
            'history' => ['present', 'array', 'max:'.config('chatbot.history_max')],
            'history.*.role' => ['required', 'string', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:'.config('chatbot.history_content_max')],
            'conversation_id' => ['nullable', 'uuid'], // made by the browser, ties one chat's messages together
            'image' => ChatbotSettings::imagesAllowed()
                ? ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.config('chatbot.image_max_kb')]
                : ['prohibited'],
        ];
    }

    /** Always a 422 the chat window can read (never a redirect: fetch() would follow it to an HTML page) */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json(['errors' => $validator->errors()], 422));
    }
}
