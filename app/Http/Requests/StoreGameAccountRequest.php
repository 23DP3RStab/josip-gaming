<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGameAccountRequest extends FormRequest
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
            'game_id' => ['required', 'integer', 'exists:games,id'],
            'rank_id' => [
                'required',
                'integer',
                Rule::exists('ranks', 'id')->where('game_id', $this->integer('game_id')),
            ],
            'in_game_name' => ['required', 'string', 'max:255'],
        ];
    }
}
