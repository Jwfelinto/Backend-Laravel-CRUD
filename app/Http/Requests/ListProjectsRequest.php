<?php

namespace App\Http\Requests;

class ListProjectsRequest extends IndexRequest
{
    public function rules(): array
    {
        $endDate = ['sometimes', 'nullable', 'date_format:Y-m-d'];

        if ($this->filled('start_date')) {
            $endDate[] = 'after_or_equal:start_date';
        }

        return [
            'client' => 'sometimes|nullable|integer|min:1',
            'location' => 'sometimes|nullable|integer|min:1',
            'installation_type' => 'sometimes|nullable|integer|min:1',
            // Comma-separated tool ids, e.g. ?tools=1,4,7
            'tools' => ['sometimes', 'nullable', 'string', 'regex:/^\d+(,\d+)*$/'],
            'date' => 'sometimes|nullable|date_format:Y-m-d',
            'start_date' => 'sometimes|nullable|date_format:Y-m-d',
            'end_date' => $endDate,
        ];
    }
}
