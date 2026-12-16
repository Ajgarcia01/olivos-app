<?php

namespace App\Http\Controllers;

use App\Http\Requests\Parcela\StoreParcelaRequest;
use App\Http\Requests\Parcela\UpdateParcelaRequest;
use App\Http\Resources\ParcelaResource;
use App\Models\Parcela;
use App\Services\ParcelaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ParcelaController extends Controller
{
    public function __construct(private readonly ParcelaService $service) {}

    public function index(): AnonymousResourceCollection
    {
        return ParcelaResource::collection($this->service->getAll());
    }

    public function store(StoreParcelaRequest $request): ParcelaResource
    {
        return new ParcelaResource($this->service->create($request->validated()));
    }

    public function show(Parcela $parcela): ParcelaResource
    {
        return new ParcelaResource($parcela);
    }

    public function update(UpdateParcelaRequest $request, Parcela $parcela): ParcelaResource
    {
        return new ParcelaResource($this->service->update($parcela, $request->validated()));
    }

    public function destroy(Parcela $parcela): JsonResponse
    {
        $this->service->delete($parcela);

        return response()->json(null, 204);
    }
}
