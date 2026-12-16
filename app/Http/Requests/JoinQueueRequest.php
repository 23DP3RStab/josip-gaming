<?php

namespace App\Http\Requests;

use App\Models\GameAccount;
use App\Models\MatchQueue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class JoinQueueRequest extends FormRequest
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
            'mic_required' => ['required', 'boolean'],
            'language' => ['required', 'string', Rule::in(MatchQueue::LANGUAGES)],
            'lobby_size' => ['required', 'integer', Rule::in(MatchQueue::LOBBY_SIZES)],
            'trusted_only' => ['sometimes', 'boolean'],
            'strict_rank' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->boolean('trusted_only') && ! $this->user()->isTrusted()) {
                    $validator->errors()->add(
                        'trusted_only',
                        'Only Trusted players (75+ reputation) can queue for Trusted-Only lobbies.'
                    );

                    return;
                }

                $account = GameAccount::with('game')->find($this->integer('game_account_id'));
                if ($account?->game && $this->integer('lobby_size') > $account->game->max_party_size) {
                    $validator->errors()->add(
                        'lobby_size',
                        "Maximum party size for {$account->game->name} is {$account->game->max_party_size}."
                    );
                }
            },
        ];
    }
}
