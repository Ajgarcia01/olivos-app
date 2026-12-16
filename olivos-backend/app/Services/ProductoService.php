<?php

namespace App\Services;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Collection;

class ProductoService
{
    public function getAll(): Collection
    {
        return Producto::orderBy('nombre')->get();
    }

    public function create(array $data): Producto
    {
        return Producto::create($data);
    }

    public function update(Producto $producto, array $data): Producto
    {
        $producto->update($data);
        return $producto;
    }

    public function delete(Producto $producto): void
    {
        $producto->delete();
    }
}
