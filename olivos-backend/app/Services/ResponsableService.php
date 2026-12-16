<?php

namespace App\Services;

use App\Models\Responsable;
use Illuminate\Database\Eloquent\Collection;

class ResponsableService
{
    public function getAll(): Collection
    {
        return Responsable::orderBy('nombre')->get();
    }

    public function create(array $data): Responsable
    {
        return Responsable::create($data);
    }

    public function delete(Responsable $responsable): void
    {
        $responsable->delete();
    }
}
