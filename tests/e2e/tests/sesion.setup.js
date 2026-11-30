const { test: setup, expect } = require('@playwright/test');
const { PASS, EMAIL, cdnLocal } = require('./apoyo');

setup('la dueña inicia sesión una vez para los demás flujos', async ({ page }) => {
  await cdnLocal(page);
  await page.goto('/login');
  await page.getByLabel('Correo').fill(EMAIL);
  await page.getByLabel('Contraseña').fill(PASS);
  await page.getByRole('button', { name: 'Entrar' }).click();
  await expect(page.getByRole('link', { name: '+ Nueva cita' })).toBeVisible();
  await page.context().storageState({ path: 'resultados/.duena.json' });
});
