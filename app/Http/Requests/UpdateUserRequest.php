<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateUserRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($this->route('user')),
            ],
            'password' => 'required|string|min:10',
            'is_admin' => [
                'sometimes',
                'boolean',
                Rule::prohibitedIf(fn () => $this->user()->cannot('changeRole', $this->route('user'))),
            ],
        ];
    }
}
