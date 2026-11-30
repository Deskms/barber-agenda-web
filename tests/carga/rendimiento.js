// Prueba de RENDIMIENTO: 20 clientas usando la app al mismo tiempo durante 2 min.
// Flujo por iteración: catálogo → disponibilidad → mis citas, con 3 s de "pensar".
import http from 'k6/http';
import { check, sleep } from 'k6';
import { BASE, TOKENS, cabeceras, diaHabil, disponibilidad } from './comun.js';

export const options = {
  scenarios: {
    carga_normal: { executor: 'constant-vus', vus: 20, duration: '2m' },
  },
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<800'],
  },
  summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'p(99)', 'max'],
};

const FECHA = diaHabil();

export default function () {
  const token = TOKENS[(__VU - 1) % TOKENS.length];
  const p = cabeceras(token);

  const cat = http.get(`${BASE}/api/movil/catalogo`, Object.assign({}, p, { tags: { endpoint: 'catalogo' } }));
  check(cat, { 'catálogo 200': (r) => r.status === 200 });
  sleep(1);

  disponibilidad(token, 1, FECHA);
  sleep(1);

  const citas = http.get(`${BASE}/api/movil/citas`, Object.assign({}, p, { tags: { endpoint: 'citas' } }));
  check(citas, { 'mis citas 200': (r) => r.status === 200 });
  sleep(3);
}
