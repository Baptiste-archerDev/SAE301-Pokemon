// Sélectionne un élément unique dans la page (ou dans un élément parent)
function $(selecteur, parent = document) {
  return parent.querySelector(selecteur);
}

// Sélectionne plusieurs éléments
function $$(selecteur, parent = document) {
  return [...parent.querySelectorAll(selecteur)];
}

// Clone le contenu
function modele(nom) {
  const gabarit = $(`#modele-${nom}`);
  if (!gabarit || !gabarit.content.firstElementChild) {
    return null;
  }
  return gabarit.content.firstElementChild.cloneNode(true);
}

// Envoie une requête HTTP vers une URL et renvoie la réponse JSON
async function requete(url, options = {}) {
  const reponse = await fetch(url, options);
  const donnees = await reponse.json();
  if (!reponse.ok) {
    // Le PHP place son explication dans le champ erreur.
    const erreur = new Error(donnees.erreur || donnees.message || 'Erreur lors de la requête.');
    erreur.statut = reponse.status;
    throw erreur;
  }
  return donnees;
}

// Stocke les en-têtes HTTP supplémentaires en mémoire (par exemple un jeton ou un identifiant)
const enTetesMemoire = {};

// Définit ou supprime un en-tête en mémoire
function definirEnTeteApi(nom, valeur) {
  if (valeur === null || valeur === undefined || valeur === '') {
    delete enTetesMemoire[nom];
  } else {
    enTetesMemoire[nom] = valeur;
  }
}