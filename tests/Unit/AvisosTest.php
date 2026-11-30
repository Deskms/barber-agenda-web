<?php

namespace Tests\Unit;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Servicio;
use App\Services\WhatsApp\Avisos;
use App\Services\WhatsApp\WhatsAppService;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Mockery;
use Mockery\MockInterface;

/**
 * Caja blanca de App\Services\WhatsApp\Avisos con un MOCK de WhatsAppService:
 * ninguna prueba llama a Meta; se verifica qué pediría el sistema enviar.
 */
class AvisosTest extends UnitTestCase
{
    private MockInterface $whatsapp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->whatsapp = Mockery::mock(WhatsAppService::class);
        config(['whatsapp.access_token' => 'token-falso']);
    }

    private function cita(?string $waId, ?string $nombre = 'Ana López'): Cita
    {
        $cita = new Cita(['inicio' => Carbon::parse('2026-10-21 11:00'), 'fin' => Carbon::parse('2026-10-21 12:00')]);
        $cita->setRelation('cliente', new Cliente(['wa_id' => $waId, 'nombre' => $nombre]));
        $cita->setRelation('servicio', new Servicio(['nombre' => 'Corte de cabello']));

        return $cita;
    }

    private function respuesta(int $status): Response
    {
        return new Response(new Psr7Response($status, [], '{}'));
    }

    public function test_confirmacion_envia_la_plantilla_con_primer_nombre_servicio_y_hora(): void
    {
        $this->whatsapp->shouldReceive('enviarPlantilla')
            ->once()
            ->withArgs(fn ($to, $plantilla, $idioma, $params) => $to === '5213312345678'
                && $plantilla === 'confirmacion_cita'
                && $params[0] === 'Ana'
                && $params[1] === 'Corte de cabello'
                && $params[3] === '11:00')
            ->andReturn($this->respuesta(200));

        $this->assertTrue((new Avisos($this->whatsapp))->confirmacion($this->cita('5213312345678')));
    }

    public function test_cancelacion_usa_la_plantilla_cita_cancelada(): void
    {
        $this->whatsapp->shouldReceive('enviarPlantilla')
            ->once()
            ->withArgs(fn ($to, $plantilla) => $plantilla === 'cita_cancelada')
            ->andReturn($this->respuesta(200));

        $this->assertTrue((new Avisos($this->whatsapp))->cancelacion($this->cita('5213312345678')));
    }

    public function test_rama_sin_wa_id_no_intenta_enviar(): void
    {
        $this->whatsapp->shouldNotReceive('enviarPlantilla');

        $this->assertFalse((new Avisos($this->whatsapp))->recordatorio($this->cita(null)));
    }

    public function test_rama_sin_token_de_meta_no_intenta_enviar(): void
    {
        config(['whatsapp.access_token' => null]);
        $this->whatsapp->shouldNotReceive('enviarPlantilla');

        $this->assertFalse((new Avisos($this->whatsapp))->confirmacion($this->cita('5213312345678')));
    }

    public function test_rama_meta_rechaza_devuelve_false(): void
    {
        $this->whatsapp->shouldReceive('enviarPlantilla')->once()->andReturn($this->respuesta(400));

        $this->assertFalse((new Avisos($this->whatsapp))->confirmacion($this->cita('5213312345678')));
    }

    public function test_rama_clienta_sin_nombre_usa_emoji(): void
    {
        $this->whatsapp->shouldReceive('enviarPlantilla')
            ->once()
            ->withArgs(fn ($to, $p, $i, $params) => $params[0] === '😊')
            ->andReturn($this->respuesta(200));

        $this->assertTrue((new Avisos($this->whatsapp))->confirmacion($this->cita('5213312345678', null)));
    }
}
