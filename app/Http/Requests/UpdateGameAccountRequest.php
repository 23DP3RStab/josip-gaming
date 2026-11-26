<?php

namespace App\Http\Requests;

use App\Models\GameAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGameAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var GameAccount $gameAccount */
        $gameAccount = $this->route('game_account');

        return $this->user()?->can('update', $gameAccount) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var GameAccount $gameAccount */
        $gameAccount = $this->route('game_account');

        return [
            'rank_id' => [
                'required',
                'integer',
                Rule::exists('ranks', 'id')->where('game_id', $gameAccount->game_id),
            ],
            'in_game_name' => ['required', 'string', 'max:255'],
        ];
    }
}
