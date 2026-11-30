<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Base de las pruebas unitarias (caja blanca).
 *
 * A diferencia de Tests\TestCase, NO usa RefreshDatabase ni siembra el
 * catálogo: estas pruebas no tocan la base de datos. Todo lo externo
 * (WhatsApp/Meta, consultas) se sustituye por dobles de prueba (mocks/stubs).
 */
abstract class UnitTestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        \Mockery::close();
        parent::tearDown();
    }
}
