<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class ClientHasProjectsException extends Exception
{
    public function __construct()
    {
        parent::__construct('Client cannot be deleted because it has projects.');
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 409);
    }
}
