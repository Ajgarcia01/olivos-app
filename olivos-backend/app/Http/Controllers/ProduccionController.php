<?php

namespace App\Http\Controllers;

use App\Http\Requests\Produccion\StoreProduccionRequest;
use App\Http\Requests\Produccion\UpdateProduccionRequest;
use App\Http\Resources\ProduccionResource;
use App\Models\Produccion;
use App\Services\ProduccionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProduccionController extends Controller
{
    public function __construct(private readonly ProduccionService $service) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return ProduccionResource::collection(
            $this->service->getAll(
                parcelaId: $request->integer('parcela_id') ?: null,
                campana:   $request->string('campana')->toString() ?: null,
            )
        );
    }

    public function store(StoreProduccionRequest $request): ProduccionResource
    {
        return new ProduccionResource($this->service->create($request->validated())->load('parcela'));
    }

    public function show(Produccion $produccion): ProduccionResource
    {
        return new ProduccionResource($produccion->load('parcela'));
    }

    public function update(UpdateProduccionRequest $request, Produccion $produccion): ProduccionResource
    {
        return new ProduccionResource($this->service->update($produccion, $request->validated())->load('parcela'));
    }

    public function destroy(Produccion $produccion): JsonResponse
    {
        $this->service->delete($produccion);

        return response()->json(null, 204);
    }
}
