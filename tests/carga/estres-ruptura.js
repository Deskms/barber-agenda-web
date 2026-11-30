// Prueba de ESFUERZO (punto de ruptura y recuperación):
// sube de 5 a 120 solicitudes/s en escalones y luego baja a 5/s para ver
// si el servidor se recupera solo después del pico.
import { TOKENS, diaHabil, disponibilidad } from './comun.js';

export const options = {
  scenarios: {
    escalera: {
      executor: 'ramping-arrival-rate',
      startRate: 5, timeUnit: '1s',
      preAllocatedVUs: 300, maxVUs: 1500,
      stages: [
        { target: 10, duration: '20s' },
        { target: 20, duration: '20s' },
        { target: 40, duration: '20s' },
        { target: 60, duration: '20s' },
        { target: 80, duration: '20s' },
        { target: 120, duration: '20s' },
        { target: 5, duration: '5s' },   // fin del pico
        { target: 5, duration: '40s' },  // recuperación
      ],
    },
  },
  summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'p(99)', 'max'],
};

const FECHA = diaHabil();

export default function () {
  const i = (__VU * 13 + __ITER) % TOKENS.length;
  disponibilidad(TOKENS[i], 1, FECHA);
}
