// Prépare les en-têtes puis appelle l'API avec la fonction requete()
async function appelApi(url, options = {}) {
  const enTetes = {
    ...enTetesMemoire,
    ...(options.headers || {})
  };

  if (options.body && !enTetes['Content-Type']) {
    enTetes['Content-Type'] = 'application/json';
  }

  return requete(url, {
    ...options,
    headers: enTetes
  });
}