<?php

namespace App\Http\Requests;

use App\Models\Conversation;
use App\Models\User;
use App\Models\UserFeedback;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreFeedbackRequest extends FormRequest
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
        $rating = $this->integer('rating');
        $allowedTags = $rating === UserFeedback::RATING_NEGATIVE
            ? UserFeedback::NEGATIVE_TAGS
            : UserFeedback::POSITIVE_TAGS;

        return [
            'recipient_id' => [
                'required',
                'integer',
                'exists:users,id',
                Rule::notIn([$this->user()->id]),
            ],
            'conversation_id' => ['required', 'integer', 'exists:conversations,id'],
            'rating' => [
                'required',
                'integer',
                Rule::in([UserFeedback::RATING_POSITIVE, UserFeedback::RATING_NEGATIVE]),
            ],
            'tags' => ['nullable', 'array', 'max:3'],
            'tags.*' => ['string', Rule::in($allowedTags)],
            'comment' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var User $giver */
                $giver = $this->user();
                $rating = $this->integer('rating');

                if ($giver->isLowTrust() && $rating === UserFeedback::RATING_NEGATIVE) {
                    $validator->errors()->add(
                        'rating',
                        'Players in Low Trust standing cannot submit negative feedback.'
                    );

                    return;
                }

                $conversation = Conversation::find($this->integer('conversation_id'));
                if (! $conversation || ! in_array($conversation->type, [Conversation::TYPE_LOBBY, Conversation::TYPE_GROUP], true)) {
                    $validator->errors()->add(
                        'conversation_id',
                        'Feedback can only be submitted for teammates from a matchmaking lobby or group chat.'
                    );

                    return;
                }

                if (! $conversation->hasParticipant($giver)) {
                    $validator->errors()->add(
                        'conversation_id',
                        'You must be a participant of this conversation to rate teammates.'
                    );

                    return;
                }

                $recipient = User::find($this->integer('recipient_id'));
                if (! $recipient || ! $conversation->hasParticipant($recipient)) {
                    $validator->errors()->add(
                        'recipient_id',
                        'Selected player is not a participant in this conversation.'
                    );
                }
            },
        ];
    }
}
