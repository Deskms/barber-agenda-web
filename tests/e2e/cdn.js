// En el entorno aislado de pruebas (AISLADO=1) no hay salida a cdn.jsdelivr.net
// ni a Google Fonts: se sirve la MISMA versión de Bootstrap (5.3.3) desde npm.
// En GitHub Actions o en la laptop no hace nada y el navegador usa el CDN real.
const path = require('path');
async function cdnLocal(page) {
  if (process.env.AISLADO !== '1') return;
  const BS = path.join(path.dirname(require.resolve('bootstrap/package.json')), 'dist');
  await page.route('https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/**', (route) => {
    route.fulfill({ path: path.join(BS, route.request().url().split('/dist/')[1]) });
  });
  await page.route('https://fonts.googleapis.com/**', (r) => r.fulfill({ status: 200, body: '', contentType: 'text/css' }));
}
module.exports = { cdnLocal };
