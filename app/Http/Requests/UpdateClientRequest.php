<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateClientRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('clients', 'email')->ignore($this->route('client')),
            ],
            'phone' => 'required|string|max:20',
            'cpf_cnpj' => [
                'required',
                'string',
                Rule::unique('clients', 'cpf_cnpj')->ignore($this->route('client')),
            ],
        ];
    }
}
