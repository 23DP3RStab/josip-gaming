<?php

namespace App\Http\Requests;

use App\Models\Conversation;
use App\Models\User;
use App\Models\UserFeedback;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBatchFeedbackRequest extends FormRequest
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
            'conversation_id' => ['required', 'integer', 'exists:conversations,id'],
            'leave_after' => ['sometimes', 'boolean'],
            'ratings' => ['required', 'array', 'min:1', 'max:10'],
            'ratings.*.recipient_id' => [
                'required',
                'integer',
                'distinct',
                'exists:users,id',
                Rule::notIn([$this->user()->id]),
            ],
            'ratings.*.rating' => [
                'required',
                'integer',
                Rule::in([UserFeedback::RATING_POSITIVE, UserFeedback::RATING_NEGATIVE]),
            ],
            'ratings.*.tags' => ['nullable', 'array', 'max:3'],
            'ratings.*.tags.*' => ['string'],
            'ratings.*.comment' => ['nullable', 'string', 'max:300'],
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

                $participantIds = $conversation->users()->pluck('users.id')->all();
                $ratings = $this->input('ratings', []);

                foreach ($ratings as $index => $entry) {
                    $ratingValue = (int) ($entry['rating'] ?? 0);
                    $recipientId = (int) ($entry['recipient_id'] ?? 0);

                    if ($giver->isLowTrust() && $ratingValue === UserFeedback::RATING_NEGATIVE) {
                        $validator->errors()->add(
                            "ratings.{$index}.rating",
                            'Players in Low Trust standing cannot submit negative feedback.'
                        );
                    }

                    if (! in_array($recipientId, $participantIds, true)) {
                        $validator->errors()->add(
                            "ratings.{$index}.recipient_id",
                            'Selected player is not a participant in this conversation.'
                        );
                    }

                    $allowedTags = $ratingValue === UserFeedback::RATING_NEGATIVE
                        ? UserFeedback::NEGATIVE_TAGS
                        : UserFeedback::POSITIVE_TAGS;

                    foreach ((array) ($entry['tags'] ?? []) as $tag) {
                        if (! in_array($tag, $allowedTags, true)) {
                            $validator->errors()->add(
                                "ratings.{$index}.tags",
                                'Selected tag does not match the feedback sentiment.'
                            );
                            break;
                        }
                    }
                }
            },
        ];
    }
}
