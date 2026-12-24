<?php

namespace App\Services;

use App\Models\Recurrente;
use App\Models\TipoTratamiento;
use App\Models\Tratamiento;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class TipoTratamientoService
{
    // Los 4 tipos originales de la app: no se pueden eliminar, solo los que
    // añada el usuario por encima de estos.
    public const TIPOS_PROTEGIDOS = ['fitosanitario', 'fertilizante', 'poda', 'riego'];

    public function getAll(): Collection
    {
        return TipoTratamiento::orderBy('nombre')->get();
    }

    public function create(array $data): TipoTratamiento
    {
        return TipoTratamiento::create($data);
    }

    public function delete(TipoTratamiento $tipoTratamiento): void
    {
        if (in_array($tipoTratamiento->nombre, self::TIPOS_PROTEGIDOS, true)) {
            throw ValidationException::withMessages([
                'nombre' => ['Este tipo de tratamiento no se puede eliminar.'],
            ]);
        }

        if (Tratamiento::where('tipo', $tipoTratamiento->nombre)->exists()
            || Recurrente::where('plantilla->tipo', $tipoTratamiento->nombre)->exists()) {
            throw ValidationException::withMessages([
                'nombre' => ['Hay tratamientos con este tipo; no se puede eliminar.'],
            ]);
        }

        $tipoTratamiento->delete();
    }
}
