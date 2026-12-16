<?php

namespace App\Http\Requests;

use App\Models\MatchQueue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePartyFiltersRequest extends FormRequest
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
            'game_account_id' => [
                'required',
                'integer',
                Rule::exists('game_accounts', 'id')->where('user_id', $this->user()->id),
            ],
            'mood' => ['required', 'string', Rule::in(MatchQueue::MOODS)],
            'language' => ['required', 'string', Rule::in(MatchQueue::LANGUAGES)],
            'lobby_size' => ['required', 'integer', Rule::in([3, 5])],
            'mic_required' => ['required', 'boolean'],
            'trusted_only' => ['sometimes', 'boolean'],
            'strict_rank' => ['sometimes', 'boolean'],
        ];
    }
}
