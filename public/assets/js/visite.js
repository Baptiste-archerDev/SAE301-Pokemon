// Le même lieu produit une épingle et une ligne de la liste.
function afficherCarte(lieux, ordinaires, choisirLieu) {
    const plan = document.querySelector('#plan');
    const destinations = document.querySelector('#destinations');
    const modeleRepere = document.querySelector('#modele-repere');
    const modeleDestination = document.querySelector('#modele-destination');
    const boutonActif = document.activeElement;

    // Garder le fond et retirer les anciens boutons si la progression change.
    plan.querySelectorAll('.repere').forEach(bouton => bouton.remove());
    destinations.replaceChildren();

    for (const lieu of lieux) {
        // Copier les modèles HTML pour ne pas déplacer les boutons des autres lieux.
        const repere = modeleRepere.content.firstElementChild.cloneNode(true);
        const ligne = modeleDestination.content.firstElementChild.cloneNode(true);
        repere.id = 'repere-' + lieu.id;
        ligne.id = 'destination-' + lieu.id;

        repere.style.left = lieu.x + '%';
        repere.style.top = lieu.y + '%';

        const etat = lieu.verrouille ? 'Verrouillé' : (lieu.trouves > 0 ? 'Vu' : '');
        ligne.querySelector('span').textContent = lieu.verrouille ? '???' : lieu.nom;
        const statut = ligne.querySelector('small');
        statut.textContent = etat;
        statut.classList.toggle('vu', !lieu.verrouille && lieu.trouves > 0);

        // Un bouton natif réagit aussi à Entrée et Espace, sans écouteur clavier supplémentaire.
        for (const bouton of [repere, ligne]) {
            const libelle = lieu.nom + (etat ? ' · ' + etat : '');
            bouton.type = 'button';
            bouton.setAttribute('aria-label', libelle);
            bouton.title = libelle;
            bouton.classList.toggle('verrouille', lieu.verrouille);
            bouton.addEventListener('click', () => choisirLieu(lieu));
        }
        plan.append(repere);
        destinations.append(ligne);

        // Après une actualisation, garder le clavier au même endroit.
        if (boutonActif === null) continue;
        if (boutonActif.id === repere.id) repere.focus({ preventScroll: true });
        if (boutonActif.id === ligne.id) ligne.focus({ preventScroll: true });
    }
    document.querySelector('#avancement').textContent = ordinaires + ' / 8 découvertes ordinaires';
}


// Affiche un élément en retirant l'attribut hidden
function afficherBloc(element) {
  if (element) {
    element.hidden = false;
  }
}

// Masque un élément en ajoutant l'attribut hidden
function masquerBloc(element) {
  if (element) {
    element.hidden = true;
  }
}

// Affiche le nom de la version choisie dans #version-choisie
function afficherVersionChoisie(version) {
  const zoneVersion = $('#version-choisie');
  if (!zoneVersion) {
    return;
  }
  if (version === 'blanche') {
    zoneVersion.textContent = 'Version choisie : Version Blanche (Reshiram)';
  } else if (version === 'noire') {
    zoneVersion.textContent = 'Version choisie : Version Noire (Zekrom)';
  } else {
    zoneVersion.textContent = '';
  }
}


// Initialise les interactions de l'écran de choix du compagnon
function initialiserSelectionCompagnon(onConfirmer) {
  const sectionSelection = $('#selection');
  const sectionAccueil = $('#accueil');
  const cartesCompagnon = $$('.carte-compagnon', sectionSelection || document);
  const boutonRetour = $('#retour-accueil');
  const boutonConfirmer = $('#confirmer-compagnon');

  let compagnonSelectionne = null;

  for (const carte of cartesCompagnon) {
    carte.addEventListener('click', () => {
      compagnonSelectionne = carte.dataset.compagnon;

      for (const autreCarte of cartesCompagnon) {
        autreCarte.classList.toggle('selectionne', autreCarte === carte);
        autreCarte.setAttribute('aria-pressed', autreCarte === carte ? 'true' : 'false');
      }

      if (boutonConfirmer) {
        boutonConfirmer.disabled = false;
      }
    });
  }

  if (boutonRetour) {
    boutonRetour.addEventListener('click', () => {
      compagnonSelectionne = null;
      for (const carte of cartesCompagnon) {
        carte.classList.remove('selectionne');
        carte.setAttribute('aria-pressed', 'false');
      }
      if (boutonConfirmer) {
        boutonConfirmer.disabled = true;
      }
      masquerBloc(sectionSelection);
      afficherBloc(sectionAccueil);
    });
  }

  if (boutonConfirmer) {
    boutonConfirmer.addEventListener('click', () => {
      if (!compagnonSelectionne) {
        return;
      }
      if (typeof onConfirmer === 'function') {
        onConfirmer(compagnonSelectionne);
      }
    });
  }
}


// Initialise le choix de version sur l'accueil et ouvre l'écran de sélection du compagnon
function initialiserChoixVersion(onVersionChoisie) {
  const sectionAccueil = $('#accueil');
  const sectionSelection = $('#selection');
  const boutonsVersion = $$('[data-version]', sectionAccueil || document);

  for (const bouton of boutonsVersion) {
    bouton.addEventListener('click', () => {
      const version = bouton.dataset.version;
      afficherVersionChoisie(version);
      masquerBloc(sectionAccueil);
      afficherBloc(sectionSelection);

      if (typeof onVersionChoisie === 'function') {
        onVersionChoisie(version);
      }
    });
  }
}


// Lit ou enregistre l'identifiant de visite dans le localStorage du navigateur
function lireVisiteId() {
  return localStorage.getItem('pokesafari_visite_id');
}

function enregistrerVisiteId(id) {
  if (id) {
    localStorage.setItem('pokesafari_visite_id', String(id));
  } else {
    localStorage.removeItem('pokesafari_visite_id');
  }
}

// Charge l'état complet de la visite (version, compagnon, lieux, progression)
async function chargerEtatVisite(visiteId) {
  if (visiteId) {
    definirEnTeteApi('X-Visite-Id', String(visiteId));
  }
  const url = visiteId
    ? `api/visite.php?visite_id=${encodeURIComponent(visiteId)}`
    : 'api/visite.php';
  return appelApi(url);
}


// Crée une nouvelle visite côté serveur avec la version et le compagnon choisis
async function demarrerVisite(version, compagnon) {
  const donnees = await appelApi('api/visite.php', {
    method: 'POST',
    body: JSON.stringify({
      version,
      compagnon
    })
  });

  if (donnees && donnees.visite_id) {
    enregistrerVisiteId(donnees.visite_id);
  }

  return donnees;
}


// Met à jour l'interface à partir de l'état renvoyé par l'API
function appliquerEtatVisite(etat, choisirLieu) {
  const sectionAccueil = $('#accueil');
  const sectionSelection = $('#selection');
  const sectionExploration = $('#exploration');

  if (!etat) {
    afficherBloc(sectionAccueil);
    masquerBloc(sectionSelection);
    masquerBloc(sectionExploration);
    return;
  }

  if (etat.version) {
    afficherVersionChoisie(etat.version);
  }

  if (Array.isArray(etat.lieux) && typeof afficherCarte === 'function') {
    const ordinaires = typeof etat.ordinaires === 'number' ? etat.ordinaires : 0;
    afficherCarte(etat.lieux, ordinaires, choisirLieu || (() => {}));
  }

  if (etat.compagnon) {
    masquerBloc(sectionAccueil);
    masquerBloc(sectionSelection);
    afficherBloc(sectionExploration);
  } else {
    afficherBloc(sectionAccueil);
    masquerBloc(sectionSelection);
    masquerBloc(sectionExploration);
  }
}


// Orchestre le démarrage de la visite et les interactions principales
async function initialiserVisite(choisirLieu) {
  let versionChoisie = null;

  initialiserChoixVersion((version) => {
    versionChoisie = version;
  });

  initialiserSelectionCompagnon(async (compagnon) => {
    if (!versionChoisie) {
      return;
    }
    try {
      const etat = await demarrerVisite(versionChoisie, compagnon);
      appliquerEtatVisite(etat, choisirLieu);
    } catch (erreur) {
      console.error('Erreur au démarrage de la visite :', erreur);
    }
  });

  const visiteIdExistant = lireVisiteId();
  if (!visiteIdExistant) {
    return;
  }

  try {
    const etat = await chargerEtatVisite(visiteIdExistant);
    appliquerEtatVisite(etat, choisirLieu);
  } catch (erreur) {
    console.warn('Reprise de visite impossible, réinitialisation locale :', erreur);
    enregistrerVisiteId(null);
  }
}

document.addEventListener('DOMContentLoaded', () => {
  initialiserVisite();
});