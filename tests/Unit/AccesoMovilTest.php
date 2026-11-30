<?php

namespace Tests\Unit;

use App\Services\Movil\AccesoMovil;
use App\Services\WhatsApp\WhatsAppService;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Caja blanca de AccesoMovil::normalizar(). WhatsAppService es un mock que
 * falla la prueba si alguien intentara enviar un mensaje.
 */
class AccesoMovilTest extends UnitTestCase
{
    public static function telefonos(): array
    {
        return [
            '10 dígitos'          => ['3312345678', '5213312345678'],
            '52 + 10 dígitos'     => ['523312345678', '5213312345678'],
            'con espacios y +'    => ['+52 (33) 1234-5678', '5213312345678'],
            'otro largo se deja'  => ['15551518872', '15551518872'],
            'vacío'               => ['', ''],
        ];
    }

    #[DataProvider('telefonos')]
    public function test_normalizar(string $entrada, string $esperado): void
    {
        $whatsapp = Mockery::mock(WhatsAppService::class);
        $whatsapp->shouldNotReceive('enviarTexto', 'enviarCodigoAcceso');

        $this->assertSame($esperado, (new AccesoMovil($whatsapp))->normalizar($entrada));
    }
}
