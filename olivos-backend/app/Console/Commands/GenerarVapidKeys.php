<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerarVapidKeys extends Command
{
    protected $signature   = 'app:generar-vapid-keys';
    protected $description = 'Genera un par de claves VAPID para notificaciones push';

    public function handle(): void
    {
        $keys = VAPID::createVapidKeys();

        $this->newLine();
        $this->info('══════════════════════════════════════════════════');
        $this->info(' Claves VAPID generadas');
        $this->info('══════════════════════════════════════════════════');
        $this->newLine();
        $this->comment('Añade estas líneas al .env del BACKEND:');
        $this->line('');
        $this->line('VAPID_SUBJECT=mailto:admin@tudominio.com');
        $this->line('VAPID_PUBLIC_KEY=' . $keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY=' . $keys['privateKey']);
        $this->newLine();
        $this->comment('Añade esta línea al .env del FRONTEND (olivos-frontend/.env):');
        $this->line('');
        $this->line('VITE_VAPID_PUBLIC_KEY=' . $keys['publicKey']);
        $this->newLine();
        $this->warn('Las claves son únicas — guarda el VAPID_PRIVATE_KEY en un lugar seguro.');
        $this->info('══════════════════════════════════════════════════');
        $this->newLine();
    }
}
