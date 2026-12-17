// Prépare les en-têtes puis appelle l'API avec la fonction requete()
async function appelApi(url, options = {}) {
  const enTetes = {
    ...enTetesMemoire,
    ...(options.headers || {})
  };

  // Le serveur vérifie cet en-tête à chaque envoi de données.
  if (options.method?.toUpperCase() === 'POST') {
    enTetes['X-PokeSafari'] = '1';
  }

  if (options.body && !enTetes['Content-Type']) {
    enTetes['Content-Type'] = 'application/json';
  }

  return requete(url, {
    ...options,
    headers: enTetes
  });
}