<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class PushNotifier
{
    public function disponiblePara(User $usuario): bool
    {
        return config('services.vapid.public_key')
            && config('services.vapid.private_key')
            && $this->dispositivos($usuario)->exists();
    }

    /** Envía a los dispositivos del usuario. Devuelve true si llegó al menos a uno. */
    public function enviar(User $usuario, array $mensaje): bool
    {
        $webPush = new WebPush([
            'VAPID' => [
                'subject'    => config('services.vapid.subject'),
                'publicKey'  => config('services.vapid.public_key'),
                'privateKey' => config('services.vapid.private_key'),
            ],
        ]);

        foreach ($this->dispositivos($usuario)->get() as $sub) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint'  => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                ]),
                json_encode($mensaje)
            );
        }

        $entregado = false;

        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) {
                $entregado = true;
                continue;
            }

            Log::warning('Push fallido: ' . $report->getReason());

            if ($report->isSubscriptionExpired()) {
                PushSubscription::where('endpoint', (string) $report->getRequest()->getUri())->delete();
            }
        }

        return $entregado;
    }

    /** Las suscripciones aún sin dueño cuentan para el primer usuario. */
    private function dispositivos(User $usuario): Builder
    {
        $esPrimero = $usuario->id === User::min('id');

        return PushSubscription::query()->where(fn ($q) => $q
            ->where('user_id', $usuario->id)
            ->when($esPrimero, fn ($q) => $q->orWhereNull('user_id')));
    }
}
