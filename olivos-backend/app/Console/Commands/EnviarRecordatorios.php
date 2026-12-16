<?php

namespace App\Console\Commands;

use App\Models\PushSubscription;
use App\Models\Tratamiento;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class EnviarRecordatorios extends Command
{
    protected $signature   = 'app:enviar-recordatorios';
    protected $description = 'Envía notificaciones push de recordatorios de tratamientos';

    public function handle(): void
    {
        if (!$this->esHoraDeAvisar()) {
            return;
        }

        $publicKey  = config('services.vapid.public_key');
        $privateKey = config('services.vapid.private_key');
        $subject    = config('services.vapid.subject');

        if (!$publicKey || !$privateKey) {
            $this->error('VAPID keys no configuradas. Ejecuta: npx web-push generate-vapid-keys');
            return;
        }

        $subscriptions = PushSubscription::all();
        if ($subscriptions->isEmpty()) {
            $this->info('Sin suscripciones push activas.');
            return;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject'    => $subject,
                'publicKey'  => $publicKey,
                'privateKey' => $privateKey,
            ],
        ]);

        $hoy   = Carbon::today();
        $count = 0;

        // Recordatorios cuya fecha ya llegó (o se pasó)
        $tratamientos = Tratamiento::with('parcela')
            ->where('recordatorio_activo', true)
            ->whereNotNull('proxima_fecha')
            ->whereDate('proxima_fecha', '<=', $hoy)
            ->get();

        foreach ($tratamientos as $t) {
            $this->enviarPush($webPush, $subscriptions, $t);
            // Aviso puntual: una vez enviado se desactiva
            $t->update([
                'recordatorio_activo' => false,
                'proxima_fecha'       => null,
            ]);
            $count++;
        }

        if ($count === 0) {
            $this->info('Sin recordatorios para hoy.');
            return;
        }

        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) {
                $this->info('Push enviado correctamente.');
            } else {
                $this->warn('Push fallido: ' . $report->getReason());
                if ($report->isSubscriptionExpired()) {
                    PushSubscription::where('endpoint', (string) $report->getRequest()->getUri())->delete();
                    $this->info('Suscripción expirada eliminada.');
                }
            }
        }
    }

    /**
     * El comando corre cada 15 min (ver routes/console.php); solo debe actuar
     * dentro de la ventana de 15 min que sigue a la hora configurada por el
     * usuario, para simular un "dailyAt" con hora dinámica.
     */
    private function esHoraDeAvisar(): bool
    {
        $hora = User::query()->value('hora_recordatorios');
        if (!$hora) {
            return false;
        }

        $objetivo = Carbon::createFromFormat('H:i:s', $hora)->setDateFrom(Carbon::now());
        $deltaSegundos = Carbon::now()->getTimestamp() - $objetivo->getTimestamp();

        return $deltaSegundos >= 0 && $deltaSegundos < 15 * 60;
    }

    private function enviarPush(WebPush $webPush, Collection $subscriptions, Tratamiento $t): void
    {
        $tipo    = ucfirst($t->tipo ?? 'Tratamiento');
        $parcela = $t->parcela?->nombre ?? 'la parcela';

        $payload = json_encode([
            'title' => "🌿 Recordatorio: {$tipo}",
            'body'  => "Toca aplicar en {$parcela}" . ($t->responsable ? " · {$t->responsable}" : ''),
            'url'   => '/tratamientos',
        ]);

        foreach ($subscriptions as $sub) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint'  => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                ]),
                $payload
            );
        }

        $this->info("Recordatorio enviado: {$tipo} en {$parcela}");
    }
}
