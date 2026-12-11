<?php

namespace App\Http\Controllers;

use App\Http\Resources\LocationResource;
use App\Services\LocationService;
use Illuminate\Http\Resources\Json\JsonResource;

class LocationController extends Controller
{
    public function __construct(private readonly LocationService $locationService) {}

    public function index(): JsonResource
    {
        $locations = $this->locationService->getAll();

        return LocationResource::collection($locations);
    }
}
