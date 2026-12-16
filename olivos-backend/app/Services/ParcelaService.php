<?php

namespace App\Services;

use App\Models\Parcela;
use Illuminate\Database\Eloquent\Collection;

class ParcelaService
{
    public function getAll(): Collection
    {
        return Parcela::orderBy('nombre')->get();
    }

    public function create(array $data): Parcela
    {
        return Parcela::create($data);
    }

    public function update(Parcela $parcela, array $data): Parcela
    {
        $parcela->update($data);

        return $parcela;
    }

    public function delete(Parcela $parcela): void
    {
        $parcela->delete();
    }
}
