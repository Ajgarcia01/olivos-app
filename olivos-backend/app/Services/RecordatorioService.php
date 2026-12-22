<?php

namespace App\Services;

use App\Mail\RecordatorioTratamientos;
use App\Models\AvisoEnviado;
use App\Models\Tratamiento;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RecordatorioService
{
    private const PUSH = 'push';
    private const CORREO = 'correo';

    public function __construct(
        private PushNotifier $push,
        private AvisosRecurrentes $recurrentes,
    ) {}

    /**
     * Envía los avisos pendientes a cada usuario, a su hora. Solo cuentan los
     * tratamientos con el recordatorio activado.
     *
     * @return array{push: int, correo: int}
     */
    public function procesar(bool $ignorarHora = false): array
    {
        $enviados = [self::PUSH => 0, self::CORREO => 0];

        $ahora = CarbonImmutable::now(config('recordatorios.zona_horaria'));
        $hoy = $ahora->toDateString();
        $usuarios = User::query()->orderBy('id')->get();

        foreach ($usuarios as $usuario) {
            if (! $ignorarHora && $ahora->format('H:i:s') < $usuario->hora_recordatorios) {
                continue;
            }

            if ($this->push->disponiblePara($usuario)) {
                $enviados[self::PUSH] += $this->avisarPorPush($usuario, $ahora);
                $enviados[self::PUSH] += $this->recurrentes->porPush($usuario);
            }

            if ($usuario->avisos_correo) {
                $enviados[self::CORREO] += $this->avisarPorCorreo($usuario, $ahora);
                $enviados[self::CORREO] += $this->recurrentes->porCorreo($usuario);
            }
        }

        $this->cerrarCumplidos($usuarios, $hoy);

        return $enviados;
    }

    /**
     * Recordatorios activos hasta una fecha que ese usuario aún no ha recibido
     * por ese canal. Los muy atrasados no se envían: siguen visibles en la app.
     */
    private function pendientes(User $usuario, string $canal, CarbonImmutable $ahora, int $diasAntes = 0): Collection
    {
        return Tratamiento::with('parcela')
            ->where('recordatorio_activo', true)
            ->whereDate('proxima_fecha', '>=', $ahora->subDays(config('recordatorios.max_dias_atraso'))->toDateString())
            ->whereDate('proxima_fecha', '<=', $ahora->addDays($diasAntes)->toDateString())
            ->orderBy('proxima_fecha')
            ->get()
            ->reject(fn (Tratamiento $t) => $this->yaAvisado($t, $usuario, $canal));
    }

    private function yaAvisado(Tratamiento $t, User $usuario, string $canal): bool
    {
        return AvisoEnviado::where(['tratamiento_id' => $t->id, 'user_id' => $usuario->id, 'canal' => $canal])
            ->whereDate('fecha', $t->proxima_fecha->toDateString())
            ->exists();
    }

    private function marcar(Tratamiento $t, User $usuario, string $canal): void
    {
        AvisoEnviado::updateOrCreate(
            ['tratamiento_id' => $t->id, 'user_id' => $usuario->id, 'canal' => $canal],
            ['fecha' => $t->proxima_fecha]
        );
    }

    private function avisarPorPush(User $usuario, CarbonImmutable $ahora): int
    {
        $enviados = 0;

        foreach ($this->pendientes($usuario, self::PUSH, $ahora) as $tratamiento) {
            $entregado = $this->push->enviar($usuario, [
                'title' => '🌿 Recordatorio: ' . ucfirst($tratamiento->tipo ?? 'tratamiento'),
                'body'  => 'Toca en ' . ($tratamiento->parcela?->nombre ?? 'la parcela')
                    . ($tratamiento->responsable ? " · {$tratamiento->responsable}" : ''),
                'url'   => '/tratamientos',
            ]);

            if ($entregado) {
                $this->marcar($tratamiento, $usuario, self::PUSH);
                $enviados++;
            }
        }

        return $enviados;
    }

    private function avisarPorCorreo(User $usuario, CarbonImmutable $ahora): int
    {
        $tratamientos = $this->pendientes($usuario, self::CORREO, $ahora, $usuario->correo_dias_antes);
        if ($tratamientos->isEmpty()) {
            return 0;
        }

        try {
            Mail::to($usuario->email)->send(new RecordatorioTratamientos($usuario, $tratamientos));
        } catch (Throwable $e) {
            // Sin marca: se reintenta en la siguiente ejecución
            report($e);
            return 0;
        }

        $tratamientos->each(fn ($t) => $this->marcar($t, $usuario, self::CORREO));

        return $tratamientos->count();
    }

    /**
     * El aviso es puntual: llegado el día, se desactiva cuando todos los
     * usuarios lo han recibido por todos los canales que tienen activos.
     */
    private function cerrarCumplidos(Collection $usuarios, string $hoy): void
    {
        $canales = $usuarios->flatMap(fn (User $u) => array_filter([
            $this->push->disponiblePara($u) ? [$u, self::PUSH] : null,
            $u->avisos_correo ? [$u, self::CORREO] : null,
        ]));

        if ($canales->isEmpty()) {
            return;
        }

        Tratamiento::where('recordatorio_activo', true)
            ->whereDate('proxima_fecha', '<=', $hoy)
            ->get()
            ->filter(fn (Tratamiento $t) => $canales->every(fn (array $c) => $this->yaAvisado($t, ...$c)))
            ->each(fn (Tratamiento $t) => $t->update(['recordatorio_activo' => false, 'proxima_fecha' => null]));
    }
}
