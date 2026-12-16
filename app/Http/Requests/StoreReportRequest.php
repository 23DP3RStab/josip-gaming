<?php

namespace App\Http\Requests;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reported_id' => [
                'required',
                'integer',
                'exists:users,id',
                Rule::notIn([$this->user()->id]),
            ],
            'conversation_id' => ['nullable', 'integer', 'exists:conversations,id'],
            'reported_message_id' => ['nullable', 'integer', 'exists:messages,id'],
            'reason' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $user = $this->user();

                if ($user->isReportBanned()) {
                    $until = $user->report_banned_until?->format('Y-m-d H:i') ?? '';
                    $validator->errors()->add(
                        'reason',
                        "Your ability to submit reports is suspended until {$until}."
                    );

                    return;
                }

                $conversationId = $this->filled('conversation_id') ? $this->integer('conversation_id') : null;
                $messageId = $this->filled('reported_message_id') ? $this->integer('reported_message_id') : null;

                if ($conversationId !== null) {
                    $conversation = Conversation::find($conversationId);
                    if (! $conversation || ! $conversation->canAccess($user)) {
                        $validator->errors()->add('conversation_id', 'You do not have access to this conversation.');

                        return;
                    }
                }

                if ($messageId !== null) {
                    $message = Message::with('conversation')->find($messageId);
                    if (! $message || $message->is_system) {
                        $validator->errors()->add('reported_message_id', 'Invalid message selected for reporting.');

                        return;
                    }

                    if ($message->user_id !== $this->integer('reported_id')) {
                        $validator->errors()->add('reported_message_id', 'Selected message does not belong to the reported user.');

                        return;
                    }

                    if ($conversationId !== null && $message->conversation_id !== $conversationId) {
                        $validator->errors()->add('reported_message_id', 'Selected message does not belong to this conversation.');

                        return;
                    }

                    if (! $message->conversation || ! $message->conversation->canAccess($user)) {
                        $validator->errors()->add('reported_message_id', 'You do not have access to this message.');
                    }
                }
            },
        ];
    }
}
