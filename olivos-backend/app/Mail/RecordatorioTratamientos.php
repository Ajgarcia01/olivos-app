<?php

namespace App\Mail;

use App\Models\Tratamiento;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RecordatorioTratamientos extends Mailable
{
    public function __construct(public User $usuario, public Collection $tratamientos) {}

    public function envelope(): Envelope
    {
        $primero = $this->tratamientos->first();

        $asunto = $this->tratamientos->count() === 1
            ? sprintf(
                '%s: %s en %s',
                $this->cuando($primero),
                ucfirst($primero->tipo ?? 'tratamiento'),
                $primero->parcela?->nombre ?? 'la parcela'
            )
            : "Tienes {$this->tratamientos->count()} tratamientos pendientes";

        return new Envelope(subject: $asunto);
    }

    public function content(): Content
    {
        $web = rtrim(config('recordatorios.url_web'), '/');

        return new Content(view: 'emails.recordatorio', with: [
            'avisos' => $this->tratamientos->map(fn (Tratamiento $t) => [
                'cuando'      => $this->cuando($t),
                'urgente'     => $this->diasHasta($t) <= 0,
                'tipo'        => ucfirst($t->tipo ?? 'tratamiento'),
                'parcela'     => $t->parcela?->nombre ?? 'la parcela',
                'fecha'       => $t->proxima_fecha->format('d/m/Y'),
                'responsable' => $t->responsable,
                'productos'   => collect($t->productos)
                    ->map(fn ($p) => trim(($p['nombre'] ?? '') . (empty($p['dosis']) ? '' : " ({$p['dosis']})")))
                    ->filter()
                    ->implode(', '),
            ]),
            'urlTratamientos' => "{$web}/tratamientos",
            'urlPerfil'       => "{$web}/perfil",
        ]);
    }

    /** Días desde hoy (en la zona del usuario) hasta la fecha del recordatorio. */
    private function diasHasta(Tratamiento $t): int
    {
        $hoy = CarbonImmutable::parse(CarbonImmutable::now(config('recordatorios.zona_horaria'))->toDateString());

        return (int) $hoy->diffInDays(CarbonImmutable::parse($t->proxima_fecha->toDateString()));
    }

    private function cuando(Tratamiento $t): string
    {
        $dias = $this->diasHasta($t);

        return match (true) {
            $dias < 0   => 'Pendiente',
            $dias === 0 => 'Hoy',
            $dias === 1 => 'Mañana',
            default     => "En {$dias} días",
        };
    }
}
