<?php

namespace App\Http\Requests;

class ListClientsRequest extends IndexRequest
{
    public function rules(): array
    {
        return [
            'name' => 'sometimes|nullable|string|max:255',
            'email' => 'sometimes|nullable|string|max:255',
            'phone' => 'sometimes|nullable|string|max:255',
            'cpf_cnpj' => 'sometimes|nullable|string|max:255',
        ];
    }
}
