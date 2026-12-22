<?php

namespace App\Console\Commands;

use App\Services\RecordatorioService;
use Illuminate\Console\Command;

class EnviarRecordatorios extends Command
{
    protected $signature   = 'app:enviar-recordatorios {--ahora : Envía sin esperar a la hora configurada}';
    protected $description = 'Envía los recordatorios de tratamientos por push y correo';

    public function handle(RecordatorioService $recordatorios): void
    {
        $enviados = $recordatorios->procesar($this->option('ahora'));

        $this->info("Push: {$enviados['push']} · Correo: {$enviados['correo']}");
    }
}
