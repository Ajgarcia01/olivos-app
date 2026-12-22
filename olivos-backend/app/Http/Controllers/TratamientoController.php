<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tratamiento\StoreTratamientoRequest;
use App\Http\Requests\Tratamiento\UpdateTratamientoRequest;
use App\Http\Resources\TratamientoResource;
use App\Models\Tratamiento;
use App\Services\TratamientoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TratamientoController extends Controller
{
    public function __construct(private readonly TratamientoService $service) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return TratamientoResource::collection(
            $this->service->getAll(
                parcelaId: $request->integer('parcela_id') ?: null,
                tipo: $request->string('tipo')->toString() ?: null,
            )
        );
    }

    public function store(StoreTratamientoRequest $request): TratamientoResource
    {
        return new TratamientoResource($this->service->create($request->validated())->load('parcela'));
    }

    public function show(Tratamiento $tratamiento): TratamientoResource
    {
        return new TratamientoResource($tratamiento->load('parcela'));
    }

    public function update(UpdateTratamientoRequest $request, Tratamiento $tratamiento): TratamientoResource
    {
        return new TratamientoResource($this->service->update($tratamiento, $request->validated())->load('parcela'));
    }

    public function destroy(Tratamiento $tratamiento): JsonResponse
    {
        $this->service->delete($tratamiento);

        return response()->json(null, 204);
    }
}
