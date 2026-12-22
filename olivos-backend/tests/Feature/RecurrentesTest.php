<?php

namespace Tests\Feature;

use App\Mail\RecordatorioRecurrentes;
use App\Models\Parcela;
use App\Models\Recurrente;
use App\Models\Tratamiento;
use App\Models\User;
use App\Services\RecordatorioService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RecurrentesTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;
    private Parcela $parcela;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dia('2026-12-22');
        $this->usuario = User::factory()->create(['avisos_correo' => true, 'hora_recordatorios' => '08:00']);
        $this->parcela = Parcela::create(['nombre' => 'La Loma']);
        Mail::fake();
    }

    private function dia(string $fecha): void
    {
        CarbonImmutable::setTestNow("{$fecha} 10:00:00");
        \Carbon\Carbon::setTestNow("{$fecha} 10:00:00");
    }

    /** Se echa el 22 de diciembre y se repite cada 20 días: toca el 11 de enero. */
    private function serie(): Recurrente
    {
        $this->actingAs($this->usuario)->postJson('/api/recurrentes', [
            'parcela_id' => $this->parcela->id, 'tipo' => 'poda', 'fecha' => '2026-12-22',
            'responsable' => 'Ana', 'cada_dias' => 20,
        ])->assertCreated();

        $serie = Recurrente::sole();
        $this->postJson("/api/recurrentes/{$serie->id}/hecho", ['fecha' => '2026-12-22'])->assertCreated();

        return $serie->fresh();
    }

    private function correos(string $fecha): int
    {
        $this->dia($fecha);

        return app(RecordatorioService::class)->procesar()['correo'];
    }

    public function test_al_marcar_la_primera_vez_se_programa_el_siguiente(): void
    {
        $serie = $this->serie();

        $this->assertSame('2027-01-11', $serie->proxima_fecha->toDateString());
        $this->assertSame($serie->id, Tratamiento::sole()->recurrente_id);
    }

    public function test_avisa_el_dia_al_siguiente_y_a_los_tres_dias(): void
    {
        $this->serie();

        $this->assertSame(0, $this->correos('2027-01-10'));
        $this->assertSame(1, $this->correos('2027-01-11'));
        $this->assertSame(0, $this->correos('2027-01-11'));
        $this->assertSame(1, $this->correos('2027-01-12'));
        $this->assertSame(0, $this->correos('2027-01-13'));
        $this->assertSame(1, $this->correos('2027-01-14'));
        $this->assertSame(0, $this->correos('2027-01-20'));
        Mail::assertSent(RecordatorioRecurrentes::class, 3);
    }

    public function test_al_marcarlo_hecho_cuenta_desde_la_fecha_real_y_deja_de_avisar(): void
    {
        $serie = $this->serie();
        $this->correos('2027-01-11');
        $this->dia('2027-01-13');

        $this->postJson("/api/recurrentes/{$serie->id}/hecho", ['fecha' => '2027-01-13'])
            ->assertCreated()
            ->assertJsonPath('data.responsable', 'Ana')
            ->assertJsonPath('data.fecha_prevista', '2027-01-11');

        $this->assertSame('2027-02-02', $serie->fresh()->proxima_fecha->toDateString());
        $this->assertSame(0, $this->correos('2027-01-14'));
        $this->assertSame(1, $this->correos('2027-02-02'));
    }

    public function test_se_puede_crear_sin_haberlo_echado_todavia(): void
    {
        $this->actingAs($this->usuario)->postJson('/api/recurrentes', [
            'parcela_id' => $this->parcela->id, 'tipo' => 'fitosanitario', 'fecha' => '2026-12-22', 'cada_dias' => 20,
        ])->assertCreated()
            ->assertJsonPath('data.proxima_fecha', '2026-12-22')
            ->assertJsonPath('data.ultima_fecha', null);

        $this->assertDatabaseCount('tratamientos', 0);
        $serie = Recurrente::sole();

        $id = $this->postJson("/api/recurrentes/{$serie->id}/hecho", [
            'fecha' => '2026-12-22', 'responsable' => 'Ana', 'tiempo_dedicado' => 2.5,
        ])->assertCreated()->assertJsonPath('data.tiempo_dedicado', 2.5)->json('data.id');
        $this->assertSame('2027-01-11', $serie->fresh()->proxima_fecha->toDateString());

        $this->deleteJson("/api/tratamientos/{$id}")->assertNoContent();
        $this->assertSame('2026-12-22', $serie->fresh()->proxima_fecha->toDateString());
    }

    public function test_el_tiempo_no_se_copia_de_la_vez_anterior(): void
    {
        $serie = $this->serie();
        Tratamiento::sole()->update(['tiempo_dedicado' => 4]);
        $this->dia('2027-01-11');

        $this->postJson("/api/recurrentes/{$serie->id}/hecho", ['fecha' => '2027-01-11'])
            ->assertCreated()
            ->assertJsonPath('data.tiempo_dedicado', null);
    }

    public function test_no_se_apunta_dos_veces_el_mismo_dia(): void
    {
        $serie = $this->serie();

        $this->postJson("/api/recurrentes/{$serie->id}/hecho", ['fecha' => '2026-12-22'])->assertUnprocessable();
        $this->assertDatabaseCount('tratamientos', 1);
    }

    public function test_aplazar_reinicia_los_avisos_sin_apuntar_nada(): void
    {
        $serie = $this->serie();
        $this->correos('2027-01-11');

        $this->postJson("/api/recurrentes/{$serie->id}/posponer", ['fecha' => '2027-01-12'])->assertOk();

        $this->assertSame(1, $this->correos('2027-01-12'));
        $this->assertSame(1, $this->correos('2027-01-13'));
        $this->assertSame('2027-01-11', $serie->fresh()->proxima_fecha->toDateString());
        $this->assertDatabaseCount('tratamientos', 1);
    }

    public function test_finalizado_no_avisa(): void
    {
        $serie = $this->serie();

        $this->putJson("/api/recurrentes/{$serie->id}", ['activo' => false])->assertOk();

        $this->assertSame(0, $this->correos('2027-01-11'));
        $this->postJson("/api/recurrentes/{$serie->id}/hecho", ['fecha' => '2027-01-11'])->assertUnprocessable();
    }

    public function test_borrar_el_ultimo_recupera_la_fecha_anterior(): void
    {
        $serie = $this->serie();
        $this->dia('2027-01-11');
        $id = $this->postJson("/api/recurrentes/{$serie->id}/hecho", ['fecha' => '2027-01-11'])->json('data.id');

        $this->deleteJson("/api/tratamientos/{$id}")->assertNoContent();

        $this->assertSame('2027-01-11', $serie->fresh()->proxima_fecha->toDateString());
    }

    public function test_un_tratamiento_recien_guardado_puede_hacerse_recurrente(): void
    {
        $t = Tratamiento::create(['parcela_id' => $this->parcela->id, 'tipo' => 'riego', 'fecha' => '2026-12-20']);

        $this->actingAs($this->usuario)
            ->postJson("/api/tratamientos/{$t->id}/recurrente", ['cada_dias' => 10])
            ->assertCreated()
            ->assertJsonPath('data.proxima_fecha', '2026-12-30')
            ->assertJsonPath('data.ultima_fecha', '2026-12-20');

        $this->postJson("/api/tratamientos/{$t->id}/recurrente", ['cada_dias' => 10])->assertUnprocessable();
        $this->assertDatabaseCount('tratamientos', 1);
    }

    public function test_sin_asignar_no_recupera_el_responsable_anterior(): void
    {
        $serie = $this->serie();
        $serie->update(['plantilla' => ['responsable' => 'Manolo'] + $serie->plantilla]);
        $this->travelTo('2027-01-12 09:00:00');

        $this->actingAs($this->usuario)
            ->postJson("/api/recurrentes/{$serie->id}/hecho", ['fecha' => '2027-01-12', 'responsable' => null])
            ->assertCreated()
            ->assertJsonPath('data.responsable', null);
    }

    public function test_editar_las_notas_no_mueve_la_fecha_de_una_serie_reactivada(): void
    {
        $serie = $this->serie();
        $this->travelTo('2027-03-01 09:00:00');
        $this->actingAs($this->usuario)->putJson("/api/recurrentes/{$serie->id}", ['activo' => false])->assertOk();
        $this->putJson("/api/recurrentes/{$serie->id}", ['activo' => true])->assertOk();

        $this->putJson('/api/tratamientos/' . $serie->tratamientos()->value('id'), ['notas' => 'x'])->assertOk();

        $this->assertSame('2027-03-01', $serie->fresh()->proxima_fecha->toDateString());
    }

    public function test_un_tratamiento_suelto_puede_contar_para_un_recurrente(): void
    {
        $serie = $this->serie();
        $t = Tratamiento::create(['parcela_id' => $this->parcela->id, 'tipo' => 'riego', 'fecha' => '2026-12-30']);

        $this->actingAs($this->usuario)
            ->postJson("/api/tratamientos/{$t->id}/vincular", ['recurrente_id' => $serie->id])
            ->assertOk()
            ->assertJsonPath('data.ultima_fecha', '2026-12-30');

        $this->assertSame($serie->id, $t->fresh()->recurrente_id);
        $this->postJson("/api/tratamientos/{$t->id}/vincular", ['recurrente_id' => $serie->id])->assertUnprocessable();
        $this->assertDatabaseCount('recurrentes', 1);
    }
}
