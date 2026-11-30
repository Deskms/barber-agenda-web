<?php
/**
 * Emite un token Sanctum YA VENCIDO para una clienta de prueba y lo imprime.
 * Lo usa la colección de Newman (CG-10) para comprobar que la API rechaza
 * tokens expirados. Solo para entornos de prueba.
 *
 *   php tests/api/token-expirado.php
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (app()->environment('production')) {
    fwrite(STDERR, "No se ejecuta en producción.\n");
    exit(1);
}

$clienta = App\Models\Cliente::where('wa_id', '5215550000002')->firstOrFail();
$token   = $clienta->createToken('expirado-prueba', ['movil'], now()->subMinute());

echo $token->plainTextToken;
