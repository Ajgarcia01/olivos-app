<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ParcelaController;
use App\Http\Controllers\ProduccionController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\RecurrenteController;
use App\Http\Controllers\ResponsableController;
use App\Http\Controllers\ResumenController;
use App\Http\Controllers\TipoTratamientoController;
use App\Http\Controllers\TratamientoController;
use Illuminate\Support\Facades\Route;

// ── Autenticación pública ────────────────────────────────────────────────────
// El middleware 'web' garantiza que la sesión siempre se inicia en esta ruta,
// independientemente de si Sanctum reconoce el origen como "stateful".
// Esto resuelve "Session store not set on request" en entornos Nginx/producción.
Route::middleware(['web', 'throttle:5,1'])->post('auth/login', [AuthController::class, 'login']);

// ── Rutas protegidas ─────────────────────────────────────────────────────────
// 'web'          → inicia la sesión en cada petición (Axios envía X-XSRF-TOKEN automáticamente)
// 'auth:sanctum' → verifica la sesión activa
Route::middleware(['web', 'auth:sanctum'])->group(function () {

    Route::post('auth/logout',   [AuthController::class, 'logout']);
    Route::get('auth/me',        [AuthController::class, 'me']);
    Route::put('auth/profile',   [AuthController::class, 'updateProfile']);
    Route::put('auth/password',  [AuthController::class, 'updatePassword']);

    Route::apiResource('parcelas',     ParcelaController::class);
    Route::apiResource('tratamientos', TratamientoController::class);
    Route::apiResource('producciones', ProduccionController::class)
        ->parameters(['producciones' => 'produccion']);
    Route::apiResource('productos',    ProductoController::class)->except(['show']);
    Route::apiResource('tipos-tratamiento', TipoTratamientoController::class)
        ->parameters(['tipos-tratamiento' => 'tipoTratamiento'])
        ->only(['index', 'store', 'destroy']);
    Route::apiResource('responsables', ResponsableController::class)->only(['index', 'store', 'destroy']);

    Route::apiResource('recurrentes', RecurrenteController::class)->only(['index', 'store', 'update']);
    Route::post('tratamientos/{tratamiento}/recurrente', [RecurrenteController::class, 'desdeTratamiento']);
    Route::post('tratamientos/{tratamiento}/vincular',   [RecurrenteController::class, 'vincular']);
    Route::post('recurrentes/{recurrente}/hecho',    [RecurrenteController::class, 'hecho']);
    Route::post('recurrentes/{recurrente}/posponer', [RecurrenteController::class, 'posponer']);

    Route::post('push-subscriptions',   [PushSubscriptionController::class, 'store']);
    Route::delete('push-subscriptions', [PushSubscriptionController::class, 'destroy']);

    Route::prefix('resumen')->group(function () {
        Route::get('/',                  [ResumenController::class, 'general']);
        Route::get('/campana/{campana}', [ResumenController::class, 'porCampana']);
        Route::get('/parcela/{parcela}', [ResumenController::class, 'porParcela']);
    });
});
