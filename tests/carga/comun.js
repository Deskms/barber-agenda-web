import http from 'k6/http';
import { check } from 'k6';

export const BASE = __ENV.BASE || 'http://127.0.0.1:8010';
export const TOKENS = JSON.parse(open('./tokens.json'));

// Siguiente día hábil (martes a sábado), al menos mañana.
export function diaHabil() {
  const d = new Date();
  d.setDate(d.getDate() + 1);
  while (![2, 3, 4, 5, 6].includes(d.getDay())) d.setDate(d.getDate() + 1);
  return d.toISOString().slice(0, 10);
}

export function cabeceras(token) {
  return { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` } };
}

export function disponibilidad(token, servicio, fecha) {
  const r = http.get(`${BASE}/api/movil/disponibilidad?servicio_id=${servicio}&fecha=${fecha}`,
    Object.assign(cabeceras(token), { tags: { endpoint: 'disponibilidad' } }));
  check(r, { 'disponibilidad 200': (x) => x.status === 200 });
  return r;
}
