<?php

namespace App\Http\Controllers;

use App\Http\Requests\Recurrente\StoreRecurrenteRequest;
use App\Http\Resources\RecurrenteResource;
use App\Http\Resources\TratamientoResource;
use App\Models\Recurrente;
use App\Models\Tratamiento;
use App\Services\RecurrenteService;
use App\Support\Hoy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RecurrenteController extends Controller
{
    public function __construct(private readonly RecurrenteService $service) {}

    public function index(): AnonymousResourceCollection
    {
        return RecurrenteResource::collection(
            Recurrente::with('parcela')->orderBy('proxima_fecha')->get()
        );
    }

    /** La fecha recibida es el día que toca por primera vez. */
    public function store(StoreRecurrenteRequest $request): RecurrenteResource
    {
        return new RecurrenteResource($this->service->crear($request->validated())->load('parcela'));
    }

    public function desdeTratamiento(Request $request, Tratamiento $tratamiento): RecurrenteResource
    {
        $data = $request->validate(['cada_dias' => ['required', 'integer', 'between:1,365']]);

        return new RecurrenteResource(
            $this->service->crearDesde($tratamiento, $data['cada_dias'])->load('parcela')
        );
    }

    public function vincular(Request $request, Tratamiento $tratamiento): RecurrenteResource
    {
        $data = $request->validate(['recurrente_id' => ['required', 'integer', 'exists:recurrentes,id']]);
        $recurrente = Recurrente::findOrFail($data['recurrente_id']);

        return new RecurrenteResource($this->service->vincular($recurrente, $tratamiento)->load('parcela'));
    }

    public function update(Request $request, Recurrente $recurrente): RecurrenteResource
    {
        $data = $request->validate([
            'cada_dias' => ['sometimes', 'integer', 'between:1,365'],
            'activo'    => ['sometimes', 'boolean'],
        ]);

        return new RecurrenteResource($this->service->actualizar($recurrente, $data)->load('parcela'));
    }

    public function hecho(Request $request, Recurrente $recurrente): TratamientoResource
    {
        $data = $request->validate([
            'fecha'       => ['required', 'date_format:Y-m-d', 'before_or_equal:' . Hoy::fecha()],
            'responsable' => ['nullable', 'string', 'max:100'],
            'tiempo_dedicado' => ['nullable', 'numeric', 'min:0', 'max:999'],
        ]);

        $tratamiento = $this->service->hecho(
            $recurrente,
            $data['fecha'],
            // Si no se envía, repite el de la última vez; si va vacío, queda sin asignar
            array_key_exists('responsable', $data) ? $data['responsable'] : ($recurrente->plantilla['responsable'] ?? null),
            isset($data['tiempo_dedicado']) ? (float) $data['tiempo_dedicado'] : null,
        );

        return new TratamientoResource($tratamiento->load('parcela'));
    }

    public function posponer(Request $request, Recurrente $recurrente): RecurrenteResource
    {
        $data = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'after:' . Hoy::fecha()],
        ]);

        return new RecurrenteResource($this->service->posponer($recurrente, $data['fecha'])->load('parcela'));
    }
}
