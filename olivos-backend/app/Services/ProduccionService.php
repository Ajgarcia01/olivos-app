<?php

namespace App\Services;

use App\Models\Produccion;
use Illuminate\Database\Eloquent\Collection;

class ProduccionService
{
    public function getAll(?int $parcelaId, ?string $campana): Collection
    {
        return Produccion::with('parcela')
            ->when($parcelaId, fn ($q) => $q->where('parcela_id', $parcelaId))
            ->when($campana, fn ($q) => $q->where('campana', $campana))
            ->orderByDesc('campana')
            ->get();
    }

    public function create(array $data): Produccion
    {
        return Produccion::create($data);
    }

    public function update(Produccion $produccion, array $data): Produccion
    {
        $produccion->update($data);

        return $produccion;
    }

    public function delete(Produccion $produccion): void
    {
        $produccion->delete();
    }
}
