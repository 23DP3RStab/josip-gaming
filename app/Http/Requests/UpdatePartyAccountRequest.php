<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePartyAccountRequest extends FormRequest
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
        ];
    }
}
