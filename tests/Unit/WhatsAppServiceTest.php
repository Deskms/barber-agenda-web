<?php

namespace Tests\Unit;

use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Caja blanca de WhatsAppService con Http::fake() como STUB de la Graph API
 * de Meta: se recorren las ramas de reintento (131030) y de plantilla de
 * respaldo (132xxx) sin salir a internet.
 */
class WhatsAppServiceTest extends UnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['whatsapp.access_token' => 't', 'whatsapp.api_version' => 'v21.0', 'whatsapp.phone_id' => '123']);
        Log::shouldReceive('channel')->andReturnSelf();
        Log::shouldReceive('info', 'warning', 'error')->andReturnNull();
    }

    public function test_rama_exito_envia_una_sola_peticion_con_bearer(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]], 200)]);

        $r = (new WhatsAppService)->enviarTexto('5213312345678', 'Hola');

        $this->assertTrue($r->successful());
        Http::assertSentCount(1);
        Http::assertSent(fn ($req) => $req->hasHeader('Authorization', 'Bearer t') && $req['to'] === '5213312345678');
    }

    public function test_rama_131030_reintenta_con_formato_alterno_de_mexico(): void
    {
        Http::fakeSequence('graph.facebook.com/*')
            ->push(['error' => ['code' => 131030]], 400)
            ->push(['messages' => [['id' => 'wamid.2']]], 200);

        $r = (new WhatsAppService)->enviarTexto('5213312345678', 'Hola');

        $this->assertTrue($r->successful());
        Http::assertSentCount(2);
        Http::assertSent(fn ($req) => $req['to'] === '523312345678');
    }

    public function test_rama_131030_con_numero_no_mexicano_no_reintenta(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['code' => 131030]], 400)]);

        $r = (new WhatsAppService)->enviarTexto('15551518872', 'Hola');

        $this->assertTrue($r->failed());
        Http::assertSentCount(1);
    }

    public function test_respaldo_132001_pasa_a_la_siguiente_plantilla(): void
    {
        Http::fakeSequence('graph.facebook.com/*')
            ->push(['error' => ['code' => 132001]], 404)
            ->push(['messages' => [['id' => 'wamid.3']]], 200);

        $r = (new WhatsAppService)->enviarPlantillaConRespaldo('5213312345678', ['nueva', 'vieja'], ['Ana']);

        $this->assertTrue($r->successful());
        Http::assertSent(fn ($req) => data_get($req->data(), 'template.name') === 'vieja');
    }

    public function test_respaldo_error_distinto_de_132xxx_no_prueba_otra(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['code' => 100]], 400)]);

        (new WhatsAppService)->enviarPlantillaConRespaldo('5213312345678', ['nueva', 'vieja']);

        Http::assertSentCount(1);
    }

    public function test_botones_se_recortan_a_3_y_20_caracteres(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response([], 200)]);

        (new WhatsAppService)->enviarBotones('5213312345678', 'Elige', [
            'a' => 'Uno', 'b' => 'Dos', 'c' => 'Un título demasiado largo para Meta', 'd' => 'Cuatro',
        ]);

        Http::assertSent(function ($req) {
            $botones = data_get($req->data(), 'interactive.action.buttons');

            return count($botones) === 3 && mb_strlen($botones[2]['reply']['title']) === 20;
        });
    }
}
