<?php

namespace App\Http\Controllers;

use App\Models\Parcela;
use App\Services\ResumenService;
use Illuminate\Http\JsonResponse;

class ResumenController extends Controller
{
    public function __construct(private readonly ResumenService $service) {}

    public function general(): JsonResponse
    {
        return response()->json($this->service->general());
    }

    public function porCampana(string $campana): JsonResponse
    {
        return response()->json($this->service->porCampana($campana));
    }

    public function porParcela(Parcela $parcela): JsonResponse
    {
        return response()->json($this->service->porParcela($parcela));
    }
}
