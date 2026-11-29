// Dev server přeposílá volání API a legacy modulu na PHP backend.
// V Dockeru je backend dostupný jako http://backend, lokálně na http://localhost:8080.
const target = process.env.BACKEND_URL || 'http://localhost:8080';

module.exports = {
  '/api': { target, changeOrigin: true },
  '/legacy': { target, changeOrigin: true },
};
