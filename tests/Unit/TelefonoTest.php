<?php

namespace Tests\Unit;

use App\Support\Telefono;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Caja blanca de App\Support\Telefono.
 * Cada caso recorre una rama distinta del match() de aWaId() y de legible().
 */
class TelefonoTest extends TestCase
{
    public static function numeros(): array
    {
        return [
            'rama 1: 10 dígitos de México'          => ['33 1234 5678', '5213312345678'],
            'rama 2: 52 + 10 dígitos'               => ['+52 33 1234 5678', '5213312345678'],
            'rama 3: ya viene como 521 + 10'        => ['5213312345678', '5213312345678'],
            'rama 4: internacional (EE. UU.)'       => ['+1 555 151 8872', '15551518872'],
            'rama 4 límite: 15 dígitos'             => ['123456789012345', '123456789012345'],
            'default: 9 dígitos (límite inferior)'  => ['331234567', null],
            'default: 16 dígitos (límite superior)' => ['1234567890123456', null],
            'default: 52 con longitud inválida'     => ['52331234567', null],
            'default: vacío'                        => ['', null],
            'default: null'                         => [null, null],
            'default: solo letras'                  => ['abc-def', null],
        ];
    }

    #[DataProvider('numeros')]
    public function test_a_wa_id_normaliza_cada_rama(?string $entrada, ?string $esperado): void
    {
        $this->assertSame($esperado, Telefono::aWaId($entrada));
    }

    public function test_legible_formatea_un_wa_id_mexicano(): void
    {
        $this->assertSame('33 1234 5678', Telefono::legible('5213312345678'));
    }

    public function test_legible_devuelve_tal_cual_lo_que_no_es_mexicano(): void
    {
        $this->assertSame('15551518872', Telefono::legible('15551518872'));
        $this->assertSame('', Telefono::legible(null));
    }
}
