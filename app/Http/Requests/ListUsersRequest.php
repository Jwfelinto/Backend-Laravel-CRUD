<?php

namespace App\Http\Requests;

class ListUsersRequest extends IndexRequest
{
    public function rules(): array
    {
        return [
            'name' => 'sometimes|nullable|string|max:255',
            'email' => 'sometimes|nullable|string|max:255',
        ];
    }
}
