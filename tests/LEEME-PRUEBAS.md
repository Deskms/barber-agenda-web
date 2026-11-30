# Pruebas de Barber Agenda (Act. 4.1 – Pruebas de Software)

| Enfoque | Dónde | Cómo se corre |
|---|---|---|
| Caja blanca (unitarias con mocks/stubs) | `tests/Unit` | `php vendor/bin/phpunit --testsuite Unit` |
| Funcionales del dominio (ya existían) | `tests/Feature` | `php vendor/bin/phpunit --testsuite Feature` |
| Cobertura de sentencias y ramas | GitHub Actions | `XDEBUG_MODE=coverage php vendor/bin/phpunit --path-coverage --coverage-text` |
| Caja gris (API REST + BD) | `tests/api` | Levantar la app y `npx newman run tests/api/BarberAgenda-API.postman_collection.json --env-var base=http://127.0.0.1:8010 --env-var token_expirado=$(php tests/api/token-expirado.php)`; luego `php tests/api/integridad.php database/database.sqlite` |
| Caja negra (E2E con video) | `tests/e2e` | `cd tests/e2e && npm ci && PANEL_PASS=<contraseña de prueba> npx playwright test` |
| Rendimiento y esfuerzo | `tests/carga` | `php tests/carga/preparar-carga.php 1000` y luego `k6 run tests/carga/rendimiento.js`, `estres-pico.js`, `estres-ruptura.js` |

Reglas:

- Ninguna prueba sale a Meta ni a Google: las unitarias usan dobles de prueba y `Http::preventStrayRequests()`.
- Las pruebas de carga y E2E se corren contra una copia con datos de prueba, **nunca** contra el sistema de la clienta.
- `token-expirado.php` y `preparar-carga.php` se niegan a correr con `APP_ENV=production`.
- El workflow `.github/workflows/pruebas.yml` corre las tres suites en cada push y guarda los reportes como artefactos.
