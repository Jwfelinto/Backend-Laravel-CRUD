<?php

namespace App\Http\Controllers;

use App\Http\Resources\InstallationTypeResource;
use App\Services\InstallationTypeService;
use Illuminate\Http\Resources\Json\JsonResource;

class InstallationTypesController extends Controller
{
    public function __construct(private readonly InstallationTypeService $installationService) {}

    public function index(): JsonResource
    {
        $installationTypes = $this->installationService->getAll();

        return InstallationTypeResource::collection($installationTypes);
    }
}
