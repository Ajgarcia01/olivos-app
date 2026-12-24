<?php

namespace App\Services;

use App\Models\AvisoEnviado;
use App\Models\Recurrente;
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

    public function __construct(private readonly RecurrenteService $recurrentes) {}

    public function create(array $data): Tratamiento
    {
        $tratamiento = Tratamiento::create($data);

        if ($tratamiento->recurrente_id) {
            $this->recalcularSerie($tratamiento->recurrente_id);
        }

        return $tratamiento;
    }

    public function update(Tratamiento $tratamiento, array $data): Tratamiento
    {
        $tratamiento->update($data);

        // Un aviso reprogramado es nuevo: olvida los envíos del anterior
        if ($tratamiento->wasChanged(['proxima_fecha', 'recordatorio_activo'])) {
            AvisoEnviado::where('tratamiento_id', $tratamiento->id)->delete();
        }

        $this->recalcularSerie($tratamiento->recurrente_id, $tratamiento->wasChanged('fecha'));

        return $tratamiento;
    }

    public function delete(Tratamiento $tratamiento): void
    {
        $tratamiento->delete();
        $this->recalcularSerie($tratamiento->recurrente_id);

        if ($tratamiento->recurrente_id && $serie = Recurrente::find($tratamiento->recurrente_id)) {
            $this->recurrentes->restaurar($serie, $tratamiento);
        }
    }

    private function recalcularSerie(?int $id, bool $reprogramar = true): void
    {
        if ($id && $serie = Recurrente::find($id)) {
            $this->recurrentes->recalcular($serie, $reprogramar);
        }
    }
}
