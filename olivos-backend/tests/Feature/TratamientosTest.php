<?php

namespace Tests\Feature;

use App\Models\AvisoEnviado;
use App\Models\Parcela;
use App\Models\TipoTratamiento;
use App\Models\Tratamiento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TratamientosTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;
    private Parcela $parcela;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = User::factory()->create();
        $this->parcela = Parcela::create(['nombre' => 'La Loma']);
    }

    private function tratamiento(array $datos = []): Tratamiento
    {
        return Tratamiento::create($datos + [
            'parcela_id' => $this->parcela->id, 'tipo' => 'poda', 'fecha' => '2026-03-01',
        ]);
    }

    public function test_al_guardar_un_aviso_la_respuesta_conserva_la_parcela(): void
    {
        $t = $this->tratamiento();

        $this->actingAs($this->usuario)
            ->putJson("/api/tratamientos/{$t->id}", ['recordatorio_activo' => true, 'proxima_fecha' => '2026-04-01'])
            ->assertOk()
            ->assertJsonPath('data.parcela.nombre', 'La Loma')
            ->assertJsonPath('data.tipo', 'poda');
    }

    public function test_reprogramar_un_aviso_permite_volver_a_enviarlo(): void
    {
        $t = $this->tratamiento();
        AvisoEnviado::create([
            'tratamiento_id' => $t->id, 'user_id' => $this->usuario->id, 'canal' => 'push', 'fecha' => '2026-04-01',
        ]);

        $this->actingAs($this->usuario)
            ->putJson("/api/tratamientos/{$t->id}", ['recordatorio_activo' => true, 'proxima_fecha' => '2026-04-01'])
            ->assertOk();

        $this->assertDatabaseCount('avisos_enviados', 0);
    }

    public function test_no_se_borra_un_tipo_con_tratamientos(): void
    {
        $tipo = TipoTratamiento::create(['nombre' => 'abonado']);
        $this->tratamiento(['tipo' => 'abonado']);

        $this->actingAs($this->usuario)
            ->deleteJson("/api/tipos-tratamiento/{$tipo->id}")
            ->assertUnprocessable();

        $this->assertDatabaseHas('tipos_tratamiento', ['nombre' => 'abonado']);
    }
}
