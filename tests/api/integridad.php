<?php
/**
 * Caja gris: verificación directa en la base de datos.
 * Busca registros huérfanos o inconsistentes después de correr la API.
 *
 *   php tests/api/integridad.php database/ci.sqlite
 */
$ruta = $argv[1] ?? 'database/database.sqlite';
$db   = new PDO('sqlite:' . $ruta);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$revisiones = [
    'Citas sin clienta'            => 'SELECT COUNT(*) FROM citas c LEFT JOIN clientes k ON k.id = c.cliente_id WHERE k.id IS NULL',
    'Citas sin servicio'           => 'SELECT COUNT(*) FROM citas c LEFT JOIN servicios s ON s.id = c.servicio_id WHERE s.id IS NULL',
    'Citas con fin <= inicio'      => 'SELECT COUNT(*) FROM citas WHERE fin <= inicio',
    'Citas confirmadas que chocan' => "SELECT COUNT(*) FROM citas a JOIN citas b ON a.id < b.id AND a.seccion_id IS b.seccion_id
                                        AND a.estado = 'confirmada' AND b.estado = 'confirmada'
                                        AND a.inicio < b.fin AND b.inicio < a.fin",
    'Canceladas sin fecha de cancelación' => "SELECT COUNT(*) FROM citas WHERE estado = 'cancelada' AND cancelada_en IS NULL",
    'Códigos de acceso huérfanos'  => 'SELECT COUNT(*) FROM codigos_acceso x LEFT JOIN clientes k ON k.id = x.cliente_id WHERE k.id IS NULL',
    'Tokens de clientas inexistentes' => "SELECT COUNT(*) FROM personal_access_tokens t LEFT JOIN clientes k ON k.id = t.tokenable_id
                                        WHERE t.tokenable_type LIKE '%Cliente' AND k.id IS NULL",
    'Difusiones huérfanas'         => 'SELECT COUNT(*) FROM difusiones d LEFT JOIN citas c ON c.id = d.cita_id WHERE c.id IS NULL',
];

$fallas = 0;
printf("%-40s %s\n", 'Revisión', 'Registros');
foreach ($revisiones as $nombre => $sql) {
    try {
        $n = (int) $db->query($sql)->fetchColumn();
    } catch (PDOException $e) {
        printf("%-40s ERROR (%s)\n", $nombre, $e->getMessage());
        $fallas++;
        continue;
    }
    printf("%-40s %d %s\n", $nombre, $n, $n === 0 ? 'OK' : 'FALLA');
    $fallas += $n > 0 ? 1 : 0;
}

$totales = $db->query("SELECT (SELECT COUNT(*) FROM clientes), (SELECT COUNT(*) FROM citas), (SELECT COUNT(*) FROM personal_access_tokens)")->fetch(PDO::FETCH_NUM);
printf("\nTotales: %d clientas, %d citas, %d tokens\n", ...$totales);

exit($fallas === 0 ? 0 : 1);
