// Pruebas E2E de caja negra del panel web de Barber Agenda (Act. 4.1).
// Graban video, traza y captura de cada prueba.
const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  testDir: './tests',
  timeout: 45_000,
  workers: 1,               // un solo navegador: los flujos comparten la agenda
  reporter: [['list'], ['html', { outputFolder: 'playwright-report', open: 'never' }], ['junit', { outputFile: 'resultados/junit-e2e.xml' }]],
  outputDir: 'resultados',
  use: {
    baseURL: process.env.BASE_URL || 'http://127.0.0.1:8010',
    viewport: { width: 1366, height: 900 },
    video: 'on',
    trace: 'on',
    screenshot: 'on',
    locale: 'es-MX',
    timezoneId: 'America/Mexico_City',
  },
  projects: [
    { name: 'sesion', testMatch: /sesion\.setup\.js/ },
    { name: 'flujos', dependencies: ['sesion'], use: { storageState: 'resultados/.duena.json' } },
  ],
});
