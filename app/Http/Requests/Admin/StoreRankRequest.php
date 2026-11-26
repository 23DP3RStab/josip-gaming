<?php

namespace App\Http\Requests\Admin;

use App\Models\Game;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Game $game */
        $game = $this->route('game');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('ranks', 'name')->where('game_id', $game->id),
            ],
            'weight' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }
}
