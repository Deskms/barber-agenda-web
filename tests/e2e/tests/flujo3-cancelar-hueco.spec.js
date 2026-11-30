// FLUJO 3 — Cancelar una cita libera el horario y aparece en «Espacios».
const { test, expect } = require('@playwright/test');
const { cdnLocal, diaHabil, celularUnico } = require('./apoyo');

const DIA = diaHabil(3);

test('CN-10 al cancelar una cita su horario queda libre y aparece en Espacios', async ({ page }) => {
  await cdnLocal(page);
  const nombre = `Cancela ${Date.now() % 100000}`;

  // 1. Agendar una cita nueva
  await page.goto(`/citas/nueva?fecha=${DIA}`);
  await page.getByLabel('Nombre').fill(nombre);
  await page.getByLabel('Celular (WhatsApp)').fill(celularUnico());
  await page.getByLabel('Servicio').selectOption({ label: 'Corte de cabello · 60 min · $180' });
  const horario = page.getByLabel('Horario libre');
  // Espera a que el sistema termine de cargar los horarios (deja de decir «Cargando…»).
  await expect(horario.locator('option').first()).toHaveAttribute('value', /^\d{2}:\d{2}$/);
  const hora = await horario.locator('option').first().getAttribute('value');
  await horario.selectOption({ index: 0 });
  await page.getByLabel('Enviarle la confirmación por WhatsApp').uncheck();
  await page.getByRole('button', { name: 'Agendar' }).click();
  await expect(page.getByText('Cita agendada.')).toBeVisible();

  // 2. Abrir la cita en la agenda y cancelarla (acepta el diálogo de confirmación)
  await page.getByRole('link', { name: new RegExp(nombre) }).first().click();
  page.once('dialog', (d) => d.accept());
  await page.getByRole('button', { name: 'Cancelar cita' }).click();
  await expect(page.getByText(new RegExp(`Canceladas hoy`))).toBeVisible();

  // 3. El horario vuelve a ofrecerse en el formulario
  await page.goto(`/citas/nueva?fecha=${DIA}`);
  await page.getByLabel('Servicio').selectOption({ label: 'Corte de cabello · 60 min · $180' });
  await expect(page.getByLabel('Horario libre').locator(`option[value="${hora}"]`)).toHaveCount(1);

  // 4. El espacio aparece en «Espacios»
  await page.getByRole('link', { name: 'Espacios' }).click();
  await expect(page.getByText(new RegExp(hora.replace(':', '\\:')))).toBeVisible();
});
