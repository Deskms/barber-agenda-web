// Prueba de ESFUERZO (pico): 1,000 solicitudes en 5 segundos contra
// disponibilidad, el endpoint más costoso (consulta + cálculo de horarios).
// Cada solicitud usa el token de una clienta distinta.
import { TOKENS, diaHabil, disponibilidad } from './comun.js';

export const options = {
  scenarios: {
    pico: {
      executor: 'constant-arrival-rate',
      rate: 200, timeUnit: '1s', duration: '5s',
      preAllocatedVUs: 1000, maxVUs: 1000,
    },
  },
  summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'p(99)', 'max'],
};

const FECHA = diaHabil();

export default function () {
  const i = (__VU * 7 + __ITER) % TOKENS.length;
  disponibilidad(TOKENS[i], 1, FECHA);
}
