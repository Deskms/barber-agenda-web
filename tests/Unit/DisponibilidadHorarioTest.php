<?php

namespace Tests\Unit;

use App\Models\HorarioAtencion;
use App\Services\Agenda\DisponibilidadService;
use Illuminate\Support\Carbon;
use Mockery;

/**
 * Caja blanca de DisponibilidadService::dentroDelHorario().
 *
 * horarioDe() consulta la base; aquí se reemplaza con un STUB (mock parcial)
 * para probar solo la lógica de comparación de horas, sin base de datos.
 */
class DisponibilidadHorarioTest extends UnitTestCase
{
    private function servicioConHorario(?HorarioAtencion $horario): DisponibilidadService
    {
        $stub = Mockery::mock(DisponibilidadService::class)->makePartial();
        $stub->shouldReceive('horarioDe')->andReturn($horario);

        return $stub;
    }

    private function martes(): HorarioAtencion
    {
        return new HorarioAtencion(['dia_semana' => 2, 'abre' => '10:00', 'cierra' => '19:00', 'activo' => true]);
    }

    private function t(string $hora): Carbon
    {
        return Carbon::parse("2026-10-20 {$hora}");
    }

    public function test_rama_sin_horario_el_negocio_esta_cerrado(): void
    {
        $s = $this->servicioConHorario(null);
        $this->assertFalse($s->dentroDelHorario($this->t('11:00'), $this->t('12:00')));
    }

    public function test_rama_cruza_medianoche_se_rechaza(): void
    {
        $s = $this->servicioConHorario($this->martes());
        $this->assertFalse($s->dentroDelHorario($this->t('23:30'), Carbon::parse('2026-10-21 00:30')));
    }

    public function test_rama_termina_exacto_a_medianoche_pasa_la_regla_del_dia_pero_no_el_cierre(): void
    {
        $s = $this->servicioConHorario($this->martes());
        $this->assertFalse($s->dentroDelHorario($this->t('23:00'), Carbon::parse('2026-10-21 00:00')));
    }

    public function test_valor_limite_inicio_exacto_a_la_apertura(): void
    {
        $s = $this->servicioConHorario($this->martes());
        $this->assertTrue($s->dentroDelHorario($this->t('10:00'), $this->t('11:00')));
    }

    public function test_valor_limite_un_minuto_antes_de_abrir(): void
    {
        $s = $this->servicioConHorario($this->martes());
        $this->assertFalse($s->dentroDelHorario($this->t('09:59'), $this->t('10:59')));
    }

    public function test_valor_limite_fin_exacto_al_cierre(): void
    {
        $s = $this->servicioConHorario($this->martes());
        $this->assertTrue($s->dentroDelHorario($this->t('18:00'), $this->t('19:00')));
    }

    public function test_valor_limite_un_minuto_despues_del_cierre(): void
    {
        $s = $this->servicioConHorario($this->martes());
        $this->assertFalse($s->dentroDelHorario($this->t('18:01'), $this->t('19:01')));
    }
}
