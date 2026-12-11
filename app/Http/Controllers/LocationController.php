<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexRequest;
use App\Http\Resources\LocationResource;
use App\Services\LocationService;
use Illuminate\Http\Resources\Json\JsonResource;

class LocationController extends Controller
{
    public function __construct(private readonly LocationService $locationService) {}

    public function index(IndexRequest $request): JsonResource
    {
        $locations = $this->locationService->getAll($request->perPage());

        return LocationResource::collection($locations);
    }
}
