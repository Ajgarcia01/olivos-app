<?php

namespace App\Services;

use App\Models\AvisoEnviado;
use App\Models\Tratamiento;
use Illuminate\Database\Eloquent\Collection;

class TratamientoService
{
    public function getAll(?int $parcelaId, ?string $tipo): Collection
    {
        return Tratamiento::with('parcela')
            ->when($parcelaId, fn ($q) => $q->where('parcela_id', $parcelaId))
            ->when($tipo, fn ($q) => $q->where('tipo', $tipo))
            ->orderByDesc('fecha')
            ->get();
    }

    public function create(array $data): Tratamiento
    {
        return Tratamiento::create($data);
    }

    public function update(Tratamiento $tratamiento, array $data): Tratamiento
    {
        $tratamiento->update($data);

        // Un aviso reprogramado es nuevo: olvida los envíos del anterior
        if ($tratamiento->wasChanged(['proxima_fecha', 'recordatorio_activo'])) {
            AvisoEnviado::where('tratamiento_id', $tratamiento->id)->delete();
        }

        return $tratamiento;
    }

    public function delete(Tratamiento $tratamiento): void
    {
        $tratamiento->delete();
    }
}
