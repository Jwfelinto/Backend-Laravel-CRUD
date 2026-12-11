<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexRequest;
use App\Http\Resources\ToolsResource;
use App\Services\ToolService;
use Illuminate\Http\Resources\Json\JsonResource;

class ToolController extends Controller
{
    public function __construct(private readonly ToolService $toolService) {}

    public function index(IndexRequest $request): JsonResource
    {
        $tools = $this->toolService->getAll($request->perPage());

        return ToolsResource::collection($tools);
    }
}
