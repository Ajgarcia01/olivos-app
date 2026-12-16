<?php

namespace App\Http\Controllers;

use App\Http\Requests\Responsable\StoreResponsableRequest;
use App\Http\Resources\ResponsableResource;
use App\Models\Responsable;
use App\Services\ResponsableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ResponsableController extends Controller
{
    public function __construct(private readonly ResponsableService $service) {}

    public function index(): AnonymousResourceCollection
    {
        return ResponsableResource::collection($this->service->getAll());
    }

    public function store(StoreResponsableRequest $request): ResponsableResource
    {
        return new ResponsableResource($this->service->create($request->validated()));
    }

    public function destroy(Responsable $responsable): JsonResponse
    {
        $this->service->delete($responsable);
        return response()->json(null, 204);
    }
}
