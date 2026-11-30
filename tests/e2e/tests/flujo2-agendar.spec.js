// FLUJO 2 — La dueña agenda una cita desde el panel
// (valores límite del celular, longitud del nombre y caracteres especiales).
const { test, expect } = require('@playwright/test');
const { cdnLocal, diaHabil, celularUnico } = require('./apoyo');

const DIA = diaHabil(2);

async function abrirFormulario(page) {
  await cdnLocal(page);
  await page.goto(`/citas/nueva?fecha=${DIA}`);
  await expect(page.getByRole('heading', { name: 'Nueva cita' })).toBeVisible();
}

async function llenar(page, { nombre, telefono }) {
  await page.getByLabel('Nombre').fill(nombre);
  await page.getByLabel('Celular (WhatsApp)').fill(telefono);
  await page.getByLabel('Servicio').selectOption({ label: 'Manicura · 45 min · $250' });
  // Primer horario libre que ofrezca el sistema para ese día.
  const horario = page.getByLabel('Horario libre');
  // Espera a que el sistema termine de cargar los horarios (deja de decir «Cargando…»).
  await expect(horario.locator('option').first()).toHaveAttribute('value', /^\d{2}:\d{2}$/);
  await horario.selectOption({ index: 0 });
  await page.getByLabel('Enviarle la confirmación por WhatsApp').uncheck();
}

test.describe('Flujo 2: agendar desde el panel', () => {
  test.beforeEach(async ({ page }) => abrirFormulario(page));

  test('CN-05 límite inferior: celular de 9 dígitos se rechaza', async ({ page }) => {
    await llenar(page, { nombre: 'Límite Nueve', telefono: '331234567' });
    await page.getByRole('button', { name: 'Agendar' }).click();
    await expect(page.getByText('Escribe el celular a 10 dígitos.')).toBeVisible();
  });

  test('CN-06 clase inválida: celular con letras se rechaza', async ({ page }) => {
    await llenar(page, { nombre: 'Con Letras', telefono: 'abcdefghij' });
    await page.getByRole('button', { name: 'Agendar' }).click();
    await expect(page.getByText('Escribe el celular a 10 dígitos.')).toBeVisible();
  });

  test('CN-07 límite superior: celular de 11 dígitos debería rechazarse', async ({ page }) => {
    // DEFECTO DEF-02: el formulario pide 10 dígitos, pero 11 a 15 dígitos se
    // aceptan como número extranjero. Se marca como fallo esperado hasta corregirlo.
    test.fail(true, 'DEF-02: 11 dígitos se aceptan como número internacional');
    await llenar(page, { nombre: 'Límite Once', telefono: '33123456789' });
    await page.getByRole('button', { name: 'Agendar' }).click();
    await expect(page.getByText('Escribe el celular a 10 dígitos.')).toBeVisible({ timeout: 4000 });
  });

  test('CN-08 nombre de 121 caracteres se corta a 120 (límite del campo)', async ({ page }) => {
    await page.getByLabel('Nombre').fill('N'.repeat(121));
    const valor = await page.getByLabel('Nombre').inputValue();
    expect(valor.length).toBe(120);
  });

  test('CN-09 clase válida con caracteres especiales: se agenda y se muestra escapado', async ({ page }) => {
    let alerta = false;
    page.on('dialog', async (d) => { alerta = true; await d.dismiss(); });
    const nombre = `Ñandú O'Connor <b>x</b> ${Date.now() % 10000}`;
    await llenar(page, { nombre, telefono: celularUnico() });
    await page.getByRole('button', { name: 'Agendar' }).click();
    await expect(page.getByText('Cita agendada.')).toBeVisible();
    await expect(page.getByText(nombre).first()).toBeVisible();   // texto literal, sin interpretar HTML
    expect(alerta).toBe(false);
  });
});
