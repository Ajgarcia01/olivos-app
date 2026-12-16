<?php

namespace App\Http\Controllers;

use App\Http\Requests\Producto\StoreProductoRequest;
use App\Http\Requests\Producto\UpdateProductoRequest;
use App\Http\Resources\ProductoResource;
use App\Models\Producto;
use App\Services\ProductoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductoController extends Controller
{
    public function __construct(private readonly ProductoService $service) {}

    public function index(): AnonymousResourceCollection
    {
        return ProductoResource::collection($this->service->getAll());
    }

    public function store(StoreProductoRequest $request): ProductoResource
    {
        return new ProductoResource($this->service->create($request->validated()));
    }

    public function update(UpdateProductoRequest $request, Producto $producto): ProductoResource
    {
        return new ProductoResource($this->service->update($producto, $request->validated()));
    }

    public function destroy(Producto $producto): JsonResponse
    {
        $this->service->delete($producto);
        return response()->json(null, 204);
    }
}
