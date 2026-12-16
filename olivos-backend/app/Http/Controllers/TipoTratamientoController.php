<?php

namespace App\Http\Controllers;

use App\Http\Requests\TipoTratamiento\StoreTipoTratamientoRequest;
use App\Http\Resources\TipoTratamientoResource;
use App\Models\TipoTratamiento;
use App\Services\TipoTratamientoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TipoTratamientoController extends Controller
{
    public function __construct(private readonly TipoTratamientoService $service) {}

    public function index(): AnonymousResourceCollection
    {
        return TipoTratamientoResource::collection($this->service->getAll());
    }

    public function store(StoreTipoTratamientoRequest $request): TipoTratamientoResource
    {
        return new TipoTratamientoResource($this->service->create($request->validated()));
    }

    public function destroy(TipoTratamiento $tipoTratamiento): JsonResponse
    {
        $this->service->delete($tipoTratamiento);
        return response()->json(null, 204);
    }
}
