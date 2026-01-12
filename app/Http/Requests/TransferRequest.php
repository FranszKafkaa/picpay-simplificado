<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'value' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'payer' => [
                'required',
                'integer',
                'different:payee',
                Rule::exists(User::class, 'id'),
            ],
            'payee' => [
                'required',
                'integer',
                'different:payer',
                Rule::exists(User::class, 'id'),
            ],
        ];
    }
}
