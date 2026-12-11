<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexRequest;
use App\Http\Resources\InstallationTypeResource;
use App\Services\InstallationTypeService;
use Illuminate\Http\Resources\Json\JsonResource;

class InstallationTypesController extends Controller
{
    public function __construct(private readonly InstallationTypeService $installationService) {}

    public function index(IndexRequest $request): JsonResource
    {
        $installationTypes = $this->installationService->getAll($request->perPage());

        return InstallationTypeResource::collection($installationTypes);
    }
}
