const { cdnLocal } = require('../cdn');

// Credenciales de PRUEBA de la dueña: llegan por variables de entorno
// (las genera el workflow o el script local); nunca se escriben en el código.
const PASS = process.env.PANEL_PASS;
if (!PASS) throw new Error('Falta PANEL_PASS (contraseña de prueba del panel).');
const EMAIL = process.env.PANEL_EMAIL || 'duena@prueba.test';

// Siguiente día de atención (martes a sábado) a partir de pasado mañana.
function diaHabil(extra = 2) {
  const d = new Date();
  d.setDate(d.getDate() + extra);
  while (![2, 3, 4, 5, 6].includes(d.getDay())) d.setDate(d.getDate() + 1);
  return d.toISOString().slice(0, 10);
}

// Celular único por corrida: si el número ya existe, el sistema reutiliza el
// registro de esa clienta (y su nombre), lo que haría depender una prueba de otra.
function celularUnico() {
  return '33' + String(Date.now()).slice(-8);
}

module.exports = { PASS, EMAIL, cdnLocal, diaHabil, celularUnico };
