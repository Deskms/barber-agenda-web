// FLUJO 1 — Inicio de sesión de la dueña (partición de equivalencia).
const { test, expect } = require('@playwright/test');
const { PASS, EMAIL, cdnLocal } = require('./apoyo');

test.use({ storageState: { cookies: [], origins: [] } });   // sin sesión

test.describe('Flujo 1: inicio de sesión', () => {
  test.beforeEach(async ({ page }) => { await cdnLocal(page); await page.goto('/login'); });

  test('CN-01 clase inválida: campos vacíos no se envían', async ({ page }) => {
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/login$/);
    const valido = await page.getByLabel('Correo').evaluate((el) => el.validity.valid);
    expect(valido).toBe(false);
  });

  test('CN-02 clase inválida: correo sin @', async ({ page }) => {
    await page.getByLabel('Correo').fill('duena.prueba.test');
    await page.getByLabel('Contraseña').fill('cualquiera');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/login$/);
    expect(await page.getByLabel('Correo').evaluate((el) => el.validity.typeMismatch)).toBe(true);
  });

  test('CN-03 clase inválida: contraseña incorrecta', async ({ page }) => {
    await page.getByLabel('Correo').fill(EMAIL);
    await page.getByLabel('Contraseña').fill('no-es-la-contraseña');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByText(/no coinciden|incorrect|inválid/i)).toBeVisible();
  });

  test('CN-04 clase válida: credenciales correctas abren la agenda', async ({ page }) => {
    await page.getByLabel('Correo').fill(EMAIL);
    await page.getByLabel('Contraseña').fill(PASS);
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page.getByRole('link', { name: '+ Nueva cita' })).toBeVisible();
    await expect(page.getByText('Resumen del día')).toBeVisible();
  });
});
