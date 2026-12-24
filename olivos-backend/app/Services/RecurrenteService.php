<?php

namespace App\Services;

use App\Models\AvisoRecurrente;
use App\Models\Recurrente;
use App\Models\Tratamiento;
use App\Support\Hoy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecurrenteService
{
    private const COPIADOS = ['tipo', 'productos', 'responsable', 'coste', 'notas'];

    /** Parte de un tratamiento ya hecho, sin cambiar sus datos. */
    public function crearDesde(Tratamiento $tratamiento, int $cadaDias): Recurrente
    {
        if ($tratamiento->recurrente_id) {
            $this->rechazar('tratamiento_id', 'Este tratamiento ya es recurrente.');
        }

        return DB::transaction(function () use ($tratamiento, $cadaDias) {
            $recurrente = $this->crear([
                'fecha'     => $tratamiento->fecha->addDays($cadaDias)->toDateString(),
                'cada_dias' => $cadaDias,
            ] + $tratamiento->only(['parcela_id', ...self::COPIADOS]));
            $tratamiento->update(['recurrente_id' => $recurrente->id]);

            return $recurrente;
        });
    }

    /** Un tratamiento apuntado a mano que cuenta como aplicación de la serie. */
    public function vincular(Recurrente $recurrente, Tratamiento $tratamiento): Recurrente
    {
        $this->exigirActivo($recurrente);
        if ($tratamiento->recurrente_id || $tratamiento->parcela_id !== $recurrente->parcela_id) {
            $this->rechazar('recurrente_id', 'Este tratamiento no puede apuntarse en ese recurrente.');
        }

        return DB::transaction(function () use ($recurrente, $tratamiento) {
            $tratamiento->update([
                'recurrente_id'  => $recurrente->id,
                'fecha_prevista' => $recurrente->proxima_fecha,
            ]);
            $this->recalcular($recurrente);

            return $recurrente;
        });
    }

    /** Nace pendiente: no apunta ningún tratamiento hasta que se marca como hecho. */
    public function crear(array $datos): Recurrente
    {
        return Recurrente::create([
            'parcela_id'    => $datos['parcela_id'],
            'cada_dias'     => $datos['cada_dias'],
            'activo'        => true,
            'proxima_fecha' => $datos['fecha'],
            'aviso_desde'   => $datos['fecha'],
            'plantilla'     => array_merge(
                array_fill_keys(self::COPIADOS, null),
                array_intersect_key($datos, array_flip(self::COPIADOS)),
            ),
        ]);
    }

    /**
     * La serie sigue al tratamiento más reciente: de él se copian los datos y
     * desde su fecha se cuenta el siguiente.
     */
    public function recalcular(Recurrente $recurrente, bool $reprogramar = true): void
    {
        $ultimo = $recurrente->tratamientos()->orderByDesc('fecha')->orderByDesc('id')->first();
        if (! $ultimo) {
            return;
        }

        $recurrente->parcela_id = $ultimo->parcela_id;
        $recurrente->plantilla = $ultimo->only(self::COPIADOS);

        if (! $reprogramar) {
            $recurrente->save();

            return;
        }

        $this->programar($recurrente, $ultimo->fecha->addDays($recurrente->cada_dias)->toDateString());
    }

    /** Apunta que se ha echado, con la fecha real. */
    public function hecho(Recurrente $recurrente, string $fecha, ?string $responsable, ?float $horas = null): Tratamiento
    {
        $this->exigirActivo($recurrente);

        // Los dos usuarios pueden contestar al mismo aviso
        if ($recurrente->tratamientos()->whereDate('fecha', $fecha)->exists()) {
            $this->rechazar('fecha', 'Ya está apuntado ese día.');
        }

        return DB::transaction(function () use ($recurrente, $fecha, $responsable, $horas) {
            // El primero manda: "sin asignar" no recupera el responsable anterior
            $tratamiento = Tratamiento::create([
                'responsable' => $responsable,
            ] + $recurrente->plantilla + [
                'parcela_id'     => $recurrente->parcela_id,
                'recurrente_id'  => $recurrente->id,
                'fecha'          => $fecha,
                'fecha_prevista' => $recurrente->proxima_fecha,
                'tiempo_dedicado' => $horas,
            ]);
            $this->recalcular($recurrente);

            return $tratamiento;
        });
    }

    /** Al borrar la única aplicación, vuelve a tocar el día que estaba previsto. */
    public function restaurar(Recurrente $recurrente, Tratamiento $borrado): void
    {
        if ($borrado->fecha_prevista && ! $recurrente->tratamientos()->exists()) {
            $this->programar($recurrente, $borrado->fecha_prevista->toDateString());
        }
    }

    /** "Todavía no": mueve el aviso sin apuntar nada ni cambiar cuándo tocaba. */
    public function posponer(Recurrente $recurrente, string $fecha): Recurrente
    {
        $this->exigirActivo($recurrente);
        $recurrente->update(['aviso_desde' => $fecha]);
        $this->olvidarAvisos($recurrente);

        return $recurrente;
    }

    public function actualizar(Recurrente $recurrente, array $datos): Recurrente
    {
        $reactivado = ($datos['activo'] ?? false) && ! $recurrente->activo;
        $recurrente->fill($datos);
        $cambiaIntervalo = $recurrente->isDirty('cada_dias');
        $recurrente->save();

        if ($cambiaIntervalo) {
            $this->recalcular($recurrente);
        }

        // Al reactivar una serie antigua no debe aparecer atrasada de meses
        if ($reactivado && $recurrente->proxima_fecha->toDateString() < Hoy::fecha()) {
            $this->programar($recurrente, Hoy::fecha());
        }

        return $recurrente;
    }

    private function programar(Recurrente $recurrente, string $fecha): void
    {
        if ($recurrente->proxima_fecha?->toDateString() !== $fecha) {
            $recurrente->proxima_fecha = $fecha;
            $recurrente->aviso_desde = $fecha;
            $this->olvidarAvisos($recurrente);
        }
        $recurrente->save();
    }

    private function olvidarAvisos(Recurrente $recurrente): void
    {
        AvisoRecurrente::where('recurrente_id', $recurrente->id)->delete();
    }

    private function exigirActivo(Recurrente $recurrente): void
    {
        if (! $recurrente->activo) {
            $this->rechazar('activo', 'Este recurrente está finalizado.');
        }
    }

    private function rechazar(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => [$mensaje]]);
    }
}
