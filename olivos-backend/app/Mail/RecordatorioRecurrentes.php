<?php

namespace App\Mail;

use App\Models\Recurrente;
use App\Models\User;
use App\Support\Hoy;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class RecordatorioRecurrentes extends Mailable
{
    public function __construct(public User $usuario, public Collection $recurrentes) {}

    public function envelope(): Envelope
    {
        $primero = $this->recurrentes->first();

        return new Envelope(subject: $this->recurrentes->count() === 1
            ? sprintf(
                '%s: %s en %s',
                $this->cuando($primero),
                ucfirst($primero->plantilla['tipo'] ?? 'tratamiento'),
                $primero->parcela?->nombre ?? 'la parcela'
            )
            : "Tienes {$this->recurrentes->count()} tratamientos recurrentes pendientes");
    }

    public function content(): Content
    {
        $web = rtrim(config('recordatorios.url_web'), '/');

        return new Content(view: 'emails.recordatorio', with: [
            'avisos' => $this->recurrentes->map(fn (Recurrente $r) => [
                'cuando'      => $this->cuando($r),
                'urgente'     => Hoy::dias(Hoy::fecha(), $r->proxima_fecha->toDateString()) <= 0,
                'tipo'        => ucfirst($r->plantilla['tipo'] ?? 'tratamiento'),
                'parcela'     => $r->parcela?->nombre ?? 'la parcela',
                'fecha'       => $r->proxima_fecha->format('d/m/Y'),
                'responsable' => $r->plantilla['responsable'] ?? null,
                'productos'   => collect($r->plantilla['productos'] ?? [])
                    ->map(fn ($p) => trim(($p['nombre'] ?? '') . (empty($p['dosis']) ? '' : " ({$p['dosis']})")))
                    ->filter()
                    ->implode(', '),
            ]),
            'urlTratamientos' => "{$web}/tratamientos?tab=recurrentes",
            'urlPerfil'       => "{$web}/perfil",
        ]);
    }

    private function cuando(Recurrente $r): string
    {
        $dias = Hoy::dias(Hoy::fecha(), $r->proxima_fecha->toDateString());

        return match (true) {
            $dias < 0   => 'Atrasado',
            $dias === 0 => 'Hoy',
            $dias === 1 => 'Mañana',
            default     => "En {$dias} días",
        };
    }
}
