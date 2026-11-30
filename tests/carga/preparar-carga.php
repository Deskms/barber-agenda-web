<?php
/**
 * Crea N clientas de prueba (números 52155590xxxx, no existen) con un token
 * de la app cada una y los guarda en tests/carga/tokens.json para k6.
 * Cada usuaria virtual de k6 usa su propio token, como una clienta real.
 *
 *   php tests/carga/preparar-carga.php 1000
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (app()->environment('production')) {
    fwrite(STDERR, "No se ejecuta en producción.\n");
    exit(1);
}

$n      = (int) ($argv[1] ?? 1000);
$tokens = [];

for ($i = 1; $i <= $n; $i++) {
    $clienta = App\Models\Cliente::firstOrCreate(
        ['wa_id' => sprintf('52155590%05d', $i)],
        ['nombre' => "Carga {$i}", 'acepta_avisos' => false],
    );
    $tokens[] = $clienta->createToken('k6', ['movil'], now()->addDay())->plainTextToken;
}

file_put_contents(__DIR__ . '/tokens.json', json_encode($tokens));
echo "Tokens creados: {$n}\n";
