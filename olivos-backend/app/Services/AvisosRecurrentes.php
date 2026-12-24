<?php

namespace App\Services;

use App\Mail\RecordatorioRecurrentes;
use App\Models\AvisoRecurrente;
use App\Models\Recurrente;
use App\Models\User;
use App\Support\Hoy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Avisa el día que toca, al día siguiente y a los tres días si nadie contesta. */
class AvisosRecurrentes
{
    private const PASOS = [0, 1, 3];

    public function __construct(private PushNotifier $push) {}

    public function porPush(User $usuario): int
    {
        $enviados = 0;

        foreach ($this->pendientes($usuario, 'push') as [$recurrente, $paso]) {
            $entregado = $this->push->enviar($usuario, [
                'title' => '🌿 Toca: ' . ucfirst($recurrente->plantilla['tipo'] ?? 'tratamiento'),
                'body'  => ($recurrente->parcela?->nombre ?? 'la parcela') . ' · ¿Lo has echado?',
                'url'   => '/tratamientos?tab=recurrentes',
            ]);

            if ($entregado) {
                $this->marcar($recurrente, $usuario, 'push', $paso);
                $enviados++;
            }
        }

        return $enviados;
    }

    public function porCorreo(User $usuario): int
    {
        $pendientes = $this->pendientes($usuario, 'correo', $usuario->correo_dias_antes);
        if ($pendientes->isEmpty()) {
            return 0;
        }

        try {
            Mail::to($usuario->email)->send(
                new RecordatorioRecurrentes($usuario, $pendientes->map(fn (array $p) => $p[0]))
            );
        } catch (Throwable $e) {
            report($e);
            return 0;
        }

        $pendientes->each(fn (array $p) => $this->marcar($p[0], $usuario, 'correo', $p[1]));

        return $pendientes->count();
    }

    /** @return Collection<int, array{Recurrente, int}> */
    private function pendientes(User $usuario, string $canal, int $diasAntes = 0): Collection
    {
        $hoy = Hoy::fecha();

        return Recurrente::with('parcela')->where('activo', true)->get()
            ->toBase()
            ->map(function (Recurrente $r) use ($usuario, $canal, $diasAntes, $hoy) {
                $desde = $r->aviso_desde->toDateString();
                // La antelación solo vale para la fecha original, no para una aplazada
                $antelacion = $desde === $r->proxima_fecha->toDateString() ? $diasAntes : 0;
                $pasos = [-$antelacion, ...self::PASOS];

                $dias = Hoy::dias($desde, $hoy);
                $alcanzados = array_filter($pasos, fn (int $p) => $p <= $dias);
                if (! $alcanzados) {
                    return null;
                }

                $paso = max($alcanzados);
                if ($dias - $paso > config('recordatorios.max_dias_atraso')) {
                    return null;
                }

                $enviado = AvisoRecurrente::where([
                    'recurrente_id' => $r->id, 'user_id' => $usuario->id, 'canal' => $canal, 'paso' => $paso,
                ])->exists();

                return $enviado ? null : [$r, $paso];
            })
            ->filter()
            ->values();
    }

    private function marcar(Recurrente $r, User $usuario, string $canal, int $paso): void
    {
        AvisoRecurrente::firstOrCreate([
            'recurrente_id' => $r->id, 'user_id' => $usuario->id, 'canal' => $canal, 'paso' => $paso,
        ]);
    }
}
