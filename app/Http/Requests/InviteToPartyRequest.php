<?php

namespace App\Http\Requests;

use App\Models\MatchQueue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteToPartyRequest extends FormRequest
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
            'user_id' => [
                'required',
                'integer',
                'exists:users,id',
                Rule::notIn([$this->user()->id]),
            ],
            'game_account_id' => [
                'nullable',
                'integer',
                Rule::exists('game_accounts', 'id')->where('user_id', $this->user()->id),
            ],
            'mood' => ['nullable', 'string', Rule::in(MatchQueue::MOODS)],
            'language' => ['nullable', 'string', Rule::in(MatchQueue::LANGUAGES)],
            'lobby_size' => ['nullable', 'integer', Rule::in(MatchQueue::LOBBY_SIZES)],
            'mic_required' => ['sometimes', 'boolean'],
            'trusted_only' => ['sometimes', 'boolean'],
            'strict_rank' => ['sometimes', 'boolean'],
        ];
    }
}
