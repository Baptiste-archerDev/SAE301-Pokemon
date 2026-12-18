import { afficherLieu, afficherGuide } from './scene.js';
import { ouvrirFiche, reinitialiserPokedex } from './pokedex.js';

let minuterieGrotte;
function effacerAlerteGrotte() {
    clearTimeout(minuterieGrotte);
    $('#info-grotte').textContent = '';
    $('#suite-carte').hidden = true;
}

function parlerSurCarte(texte, conseil) {
    effacerAlerteGrotte();
    $('#conseil-carte').textContent = texte;
    $('#suite-carte').hidden = false;
    $('#suite-carte').onclick = () => {
        effacerAlerteGrotte();
        $('#conseil-carte').textContent = conseil;
    };
}

function expliquerGrotte(nombre, conseil) {
    parlerSurCarte('Ajoute les huit Pokémon ordinaires au Pokédex. ' + nombre + '/8 découverts.', conseil);
    $('#info-grotte').textContent = 'Grotte verrouillée · ' + nombre + '/8 découvertes';
    minuterieGrotte = setTimeout(() => { $('#info-grotte').textContent = ''; }, 3500);
}

// Le serveur ne fournit un tour spécial que pour le compagnon shiny choisi.
function preparerEtoile(image, { visite, secret, conseil }, parler) {
    const etoile = image.closest('.guide').querySelector('.etoile');
    etoile.hidden = !secret;
    etoile.onclick = null;
    if (!secret) return;
    etoile.setAttribute('aria-label', 'Jouer avec ' + visite.compagnon.nom);
    let encore = false;
    etoile.onclick = () => {
        const tour = visite.total === 9 ? 'finale' : encore ? 'encore' : secret.tour;
        const suffixe = visite.moment === 'Nuit' ? '-nuit' : '';
        const duree = tour === 'finale' ? 1990 : encore ? 1680 : 1900;
        parler(tour === 'finale' ? secret.finale : encore ? secret.encore : secret.texte, conseil);
        animerDansLieu(image, visite.compagnon.image, tour + suffixe, duree);
        encore = !encore;
    };
}

function preparerEtoileLieu(scene) {
    preparerEtoile($('#portrait-guide'), scene, (texte, conseil) => {
        afficherGuide(scene.visite.compagnon, texte, conseil, false);
    });
}

// Un lieu ordinaire a deux rencontres distinctes, une de jour et une de nuit.
// La grotte ne contient que le légendaire de la version choisie.
function lieuDecouvert(lieu) {
    return lieu.trouves >= (lieu.grotte ? 1 : 2);
}

// Le même lieu produit une épingle et une ligne de la liste.
function afficherCarte(carte, choisirLieu) {
    const { lieux, visite, conseil } = carte;
    effacerAlerteGrotte();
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
        repere.style.top = 'clamp(var(--marge-repere), ' + lieu.y + '%, 100% - var(--marge-repere))';

        const etat = lieu.verrouille ? 'Verrouillé · ' + visite.ordinaires + '/8' : (lieuDecouvert(lieu) ? 'Vu' : (lieu.trouves === 1 ? '1/2' : ''));
        ligne.querySelector('span').textContent = lieu.verrouille ? '???' : lieu.nom;
        const statut = ligne.querySelector('small');
        statut.textContent = etat;
        statut.classList.toggle('vu', !lieu.verrouille && lieuDecouvert(lieu));

        // Un bouton natif réagit aussi à Entrée et Espace, sans écouteur clavier supplémentaire.
        for (const bouton of [repere, ligne]) {
            const libelle = lieu.verrouille ? 'Lieu inconnu · ' + etat : lieu.nom + (etat ? ' · ' + etat : '');
            bouton.type = 'button';
            bouton.title = libelle;
            // La ligne de la liste se nomme par son texte visible (WCAG 2.5.3). Le repère n'a pas de texte.
            if (bouton === repere || lieu.verrouille) bouton.setAttribute('aria-label', libelle);
            bouton.classList.toggle('verrouille', lieu.verrouille);
            bouton.addEventListener('click', () => {
                if (lieu.verrouille) return expliquerGrotte(visite.ordinaires, conseil);
                effacerAlerteGrotte();
                $('#conseil-carte').textContent = conseil;
                choisirLieu(lieu);
            });
        }
        plan.append(repere);
        destinations.append(ligne);

        // Après une actualisation, garder le clavier au même endroit.
        if (boutonActif === null) continue;
        if (boutonActif.id === repere.id) repere.focus({ preventScroll: true });
        if (boutonActif.id === ligne.id) ligne.focus({ preventScroll: true });
    }
    const ordinaires = lieux.filter(lieu => !lieu.grotte);
    const vus = ordinaires.filter(lieuDecouvert).length;
    $('#avancement').textContent = vus + '/' + ordinaires.length + (vus === 1 ? ' lieu découvert' : ' lieux découverts');
    $('#nom-guide-carte').textContent = visite.compagnon.nom;
    $('#portrait-carte').hidden = false;
    animerDansLieu($('#portrait-carte'), visite.compagnon.image);
    preparerEtoile($('#portrait-carte'), carte, parlerSurCarte);
    $('#conseil-carte').textContent = conseil;
}

// Le numéro et le jeton restent dans cet onglet. Seul le serveur gère le cookie.
function garderAcces(visite) {
  definirEnTeteApi('X-Id-Visite', visite.id_visite);
  definirEnTeteApi('X-Jeton-Visite', visite.jeton);
}

function envoyerVisite(donnees) {
  return appelApi('api/visite.php', {
    method: 'POST',
    body: JSON.stringify(donnees)
  });
}

function initialiserVisite() {
  const accueil = $('#accueil');
  const selection = $('#selection');
  const exploration = $('#exploration');
  const consentement = $('#consentement');
  const reprendre = $('.resume-button');
  const confirmer = $('#confirmer-compagnon');
  const liste = $('#liste-compagnons');
  const retour = $('#retour-accueil');
  let mode;
  let compagnonId;
  let enCours = false;

  const alerte = $('#erreur-visite');
  const reessayer = $('#reessayer');
  function fermerAlerte() {
    alerte.hidden = true;
    reessayer.onclick = null;
  }
  $('#fermer-alerte').onclick = fermerAlerte;
  $('#retour-carte').addEventListener('click', fermerAlerte);

  // On ne lance pas une deuxième visite si le joueur clique deux fois.
  async function executer(action, reprise = null) {
    if (enCours) return;
    fermerAlerte();
    enCours = true;
    try {
      await action();
    } catch (erreur) {
      alerte.hidden = false;
      $('#message-visite').textContent = erreur.statut || erreur.image
        ? erreur.message : 'Connexion interrompue. Vérifie ton réseau.';
      // Ne pas renvoyer automatiquement une création de visite ou une confirmation.
      reessayer.hidden = !reprise || (erreur.statut >= 400 && erreur.statut < 500);
      reessayer.onclick = reprise;
    } finally {
      enCours = false;
    }
  }

  // On utilise les trois compagnons et le tirage shiny reçus du serveur.
  function afficherChoix(visite) {
    const choix = visite.choix;
    let centre = 0;
    for (const ancienne of $$('.carte-compagnon', liste)) ancienne.remove();

    // Chaque carte garde son image, même quand elle passe du côté au centre.
    const cartes = choix.map((compagnon, index) => {
      const carte = modele('compagnon');
      $('.sprite', carte).src = compagnon.image;
      $('.identite img', carte).src = 'assets/images/interface/' + compagnon.type.toLowerCase() + '.webp';
      $('.nom-compagnon', carte).textContent = compagnon.nom;
      $('.type-compagnon', carte).textContent = compagnon.type + (compagnon.shiny ? ' · Shiny' : '');
      carte.onclick = () => choisir(index);
      liste.insertBefore(carte, $('.precedent', liste));
      return carte;
    });

    function choisir(index) {
      // Boucler du dernier compagnon au premier, et inversement.
      centre = (index + choix.length) % choix.length;
      const actif = choix[centre];
      compagnonId = actif.id;
      selection.dataset.type = actif.type;
      confirmer.textContent = 'Choisir ' + actif.nom;
      cartes.forEach((carte, i) => {
        carte.classList.toggle('vedette', i === centre);
        carte.classList.toggle('apercu', i !== centre);
        carte.classList.toggle('droite', i === (centre + 1) % choix.length);
        carte.setAttribute('aria-pressed', String(i === centre));
      });
    }

    $('.precedent', liste).onclick = () => choisir(centre - 1);
    $('.suivant', liste).onclick = () => choisir(centre + 1);
    liste.onkeydown = evenement => {
      if (!['ArrowLeft', 'ArrowRight'].includes(evenement.key)) return;
      evenement.preventDefault();
      choisir(centre + (evenement.key === 'ArrowRight' ? 1 : -1));
      cartes[centre].focus();
    };
    choisir(0);
    selection.hidden = false;
    cartes[centre].focus();
  }

  const moments = $$('.moment button', exploration);
  let moment;
  let lieuActif;

  function reglerMoment(valeur) {
    moment = valeur;
    $('#carte').classList.toggle('nuit', moment === 'Nuit');
    exploration.classList.toggle('nuit', moment === 'Nuit');
    for (const bouton of moments) {
      bouton.setAttribute('aria-pressed', String(bouton.dataset.moment === moment));
    }
  }

  $('.moment', exploration).onclick = evenement => executer(async () => {
    const choix = evenement.target.dataset.moment;
    if (!choix || choix === moment) return;
    const demande = { moment: choix };
    // Sans identifiant de lieu, le serveur renvoie la carte.
    if (!$('#scene').hidden) demande.lieu_id = lieuActif;
    const resultat = await appelApi('api/moment.php', {
      method: 'POST',
      body: JSON.stringify(demande)
    });
    reglerMoment(resultat.visite.moment);
    if (resultat.lieux) {
      afficherCarte(resultat, choisirLieu);
    } else if (!$('#scene').hidden) {
      // Ne pas rouvrir le lieu si le joueur est revenu à la carte.
      await presenterScene(resultat);
    }
  }, () => {
    if (evenement.target.dataset.moment === moment && lieuActif) {
      choisirLieu({ id: lieuActif });
    } else {
      evenement.target.click();
    }
  });

  function afficherBilan(progression) {
    $('#bilan-visite').textContent = 'Version ' + progression.mode + ' · ' + progression.compagnon.nom
      + ' · Pokémon découverts : ' + progression.total + ' / 9';
  }

  async function presenterScene(scene) {
    const affiche = await afficherLieu(scene, rencontre => {
      ouvrirFiche(rencontre.pokemon, scene, async ajout => {
        afficherBilan(ajout.visite);
        if (!$('#scene').hidden && lieuActif === scene.lieu.id && moment === scene.visite.moment) {
          scene.visite = ajout.visite;
          scene.conseil = ajout.conseil;
          afficherGuide(ajout.visite.compagnon, scene.anecdote, ajout.conseil, true);
          preparerEtoileLieu(scene);
          if (!ajout.deja) {
            // Le portrait est masqué tant que la fiche est ouverte.
            const reagir = () => {
              const { total, compagnon } = ajout.visite;
              if (total === 9 && scene.secret) {
                $('#guide-scene .etoile').click();
              } else {
                const action = total === 9 ? 'fierte' : total === 8 ? 'surprise' : 'joie';
                animerDansLieu($('#portrait-guide'), compagnon.image, action, 1850);
              }
            };
            if ($('#fiche').open) $('#fiche').addEventListener('close', reagir, { once: true });
            else reagir();
          }
        }
        // Le serveur décide des lieux vus et du déverrouillage de la grotte.
        try {
          const carte = await appelApi('api/carte.php');
          afficherCarte(carte, choisirLieu);
        } catch {
          $('#conseil-carte').textContent = 'Découverte enregistrée, carte à actualiser.';
        }
      });
    });
    if (affiche) preparerEtoileLieu(scene);
    return affiche;
  }

  function choisirLieu(lieu) {
    executer(async () => {
      // Le serveur vérifie aussi le verrou de la grotte.
      const scene = await appelApi('api/lieu.php?id=' + lieu.id);
      reglerMoment(scene.visite.moment);
      if (await presenterScene(scene)) lieuActif = lieu.id;
    }, () => choisirLieu(lieu));
  }

  async function afficherVisite(visite, reprise = false) {
    if (!visite.compagnon) {
      accueil.hidden = true;
      afficherChoix(visite);
      return;
    }

    // Conserver l’écran précédent si la carte ne peut pas être chargée.
    const carte = await appelApi('api/carte.php');
    const progression = carte.visite;
    afficherCarte(carte, choisirLieu);
    if (reprise && carte.reprise && carte.reprise !== carte.conseil) {
      parlerSurCarte(carte.reprise, carte.conseil);
    }
    reglerMoment(progression.moment);
    accueil.hidden = true;
    selection.hidden = true;
    exploration.hidden = false;
    afficherBilan(progression);
    $('#bilan-visite').focus();
  }

  // Au chargement, on vérifie seulement si une reprise est possible.
  async function verifierSauvegarde() {
    const etat = await appelApi('api/visite.php');
    reprendre.hidden = !etat.reprise;
    $('#ancienne-visite').hidden = !etat.reprise;
  }

  for (const lien of $$('.version-link', accueil)) {
    lien.onclick = evenement => {
      evenement.preventDefault();
      if (enCours) return;
      mode = lien.dataset.mode;
      consentement.showModal();
    };
  }

  function commencer(memoriser) {
    consentement.close();
    executer(async () => {
      const visite = await envoyerVisite({ action: 'nouvelle', mode, memoriser });
      garderAcces(visite);
      await afficherVisite(visite);
    });
  }

  $('#accepter-cookies').onclick = () => commencer(true);
  $('#refuser-cookies').onclick = () => commencer(false);
  $('#annuler-visite').onclick = () => consentement.close();

  reprendre.onclick = () => executer(async () => {
    try {
      const visite = await envoyerVisite({ action: 'reprendre' });
      garderAcces(visite);
      await afficherVisite(visite, true);
    } catch (erreur) {
      if (erreur.statut === 401) {
        // La visite a expiré depuis l'ouverture de l'accueil.
        reprendre.hidden = true;
        $('#ancienne-visite').hidden = true;
      }
      throw erreur;
    }
  }, () => reprendre.click());

  confirmer.onclick = () => executer(async () => {
    const visite = await envoyerVisite({ action: 'confirmer', compagnon_id: compagnonId });
    await afficherVisite(visite);
  });

  function quitterVisite() {
    return executer(async () => {
      if (!exploration.hidden && !window.confirm('Retourner au choix des versions ? Sans cookie, ta progression sera perdue.')) return;
      reinitialiserPokedex();
      exploration.hidden = true;
      brouillons.clear();
      garderAcces({});
      selection.hidden = true;
      accueil.hidden = false;
      reprendre.hidden = true;
      $('.version-link', accueil).focus();
      await verifierSauvegarde();
    });
  }

  $('#versions').onclick = quitterVisite;
  retour.onclick = quitterVisite;


  function verifierAccueil() {
    executer(verifierSauvegarde, verifierAccueil);
  }
  verifierAccueil();
}

// ---------- Journal privé et signalements du lieu (B3) ----------

// Le lieu affiché et ses notes arrivent avec la scène (événement envoyé par scene.js).
const vueLieu = { lieu: null, notes: [] };
// Brouillon de note conservé pour chaque lieu quand on ferme le journal sans enregistrer.
const brouillons = new Map();
const formatDate = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'long', timeStyle: 'short' });

// Même calcul que mb_strlen en PHP : un accent ou un emoji compte pour un caractère.
function tailleTexte(texte) {
  return [...texte.trim()].length;
}

function compter(champ, compteur) {
  const taille = tailleTexte(champ.value);
  compteur.textContent = taille + ' / 300';
  compteur.classList.toggle('trop-long', taille > 300);
}

function afficherNotes() {
  const bloc = $('#mes-observations');
  const liste = $('ol', bloc);
  bloc.hidden = vueLieu.notes.length === 0;
  liste.replaceChildren();
  for (const note of vueLieu.notes) {
    const ligne = modele('note');
    const date = $('time', ligne);
    date.dateTime = note.date;
    date.textContent = formatDate.format(new Date(note.date));
    // textContent : le texte du visiteur n'est jamais interprété comme du HTML.
    $('p', ligne).textContent = note.texte;
    liste.append(ligne);
  }
}

// Le Pokédex ouvert passerait au-dessus de la fenêtre : on le replie d'abord.
function replierPokedex() {
  if (!$('#pokedex').hidden) $('#replier').click();
}

// Vérifie le texte, envoie la requête et garde le texte si l'envoi échoue.
function preparerFormulaire(dialogue, route, succes) {
  const formulaire = $('form', dialogue);
  const champ = formulaire.elements.texte;
  const compteur = $('output', formulaire);
  const erreur = $('.erreur', dialogue);
  let envoiEnCours = false;

  champ.addEventListener('input', () => compter(champ, compteur));

  // Échap ne ferme pas la fenêtre pendant l'envoi.
  dialogue.addEventListener('cancel', evenement => {
    if (envoiEnCours) evenement.preventDefault();
  });

  formulaire.addEventListener('submit', async evenement => {
    evenement.preventDefault();
    if (envoiEnCours || !vueLieu.lieu) return;
    const texte = champ.value.trim();
    const taille = tailleTexte(texte);
    if (taille < 1 || taille > 300) {
      erreur.textContent = 'Écris entre 1 et 300 caractères.';
      champ.focus();
      return;
    }

    erreur.textContent = '';
    envoiEnCours = true;
    const boutons = $$('button', dialogue);
    for (const bouton of boutons) bouton.disabled = true;
    try {
      const resultat = await appelApi(route, {
        method: 'POST',
        body: JSON.stringify({ lieu_id: vueLieu.lieu.id, texte })
      });
      formulaire.reset();
      compter(champ, compteur);
      succes(resultat);
    } catch (probleme) {
      // Sans réponse du serveur, fetch renvoie une erreur sans statut.
      erreur.textContent = probleme.statut ? probleme.message : 'Impossible de joindre le serveur. Ton texte est gardé, réessaie.';
    } finally {
      envoiEnCours = false;
      for (const bouton of boutons) bouton.disabled = false;
    }
  });
}

function initialiserJournal() {
  const journal = $('#journal');
  const signalement = $('#signalement');
  const message = $('#message-lieu');
  const texteNote = $('#texte-note');

  document.addEventListener('lieu-affiche', evenement => {
    vueLieu.lieu = evenement.detail.lieu;
    vueLieu.notes = Array.isArray(evenement.detail.notes) ? evenement.detail.notes : [];
    message.textContent = '';
  });

  $('#mes-notes').addEventListener('click', () => {
    if (!vueLieu.lieu) return;
    replierPokedex();
    $('#sous-titre-note').textContent = vueLieu.lieu.nom + ' · Observation personnelle';
    texteNote.value = brouillons.get(vueLieu.lieu.id) || '';
    $('.erreur', journal).textContent = '';
    compter(texteNote, $('#taille-note'));
    afficherNotes();
    journal.showModal();
    journal.scrollTop = 0;
  });

  journal.addEventListener('close', () => {
    if (vueLieu.lieu) brouillons.set(vueLieu.lieu.id, texteNote.value);
  });

  $('#signaler').addEventListener('click', () => {
    if (!vueLieu.lieu) return;
    replierPokedex();
    $('#titre-signalement').textContent = 'Signaler un problème';
    $('#lieu-signale').textContent = vueLieu.lieu.nom;
    $('#confirmation').hidden = true;
    $('#formulaire-signalement').hidden = false;
    $('#probleme').value = '';
    compter($('#probleme'), $('#taille-signalement'));
    $('.erreur', signalement).textContent = '';
    signalement.classList.remove('confirme');
    signalement.showModal();
  });

  for (const bouton of $$('[data-fermer]')) {
    bouton.addEventListener('click', () => bouton.closest('dialog').close());
  }

  preparerFormulaire(journal, 'api/observations.php', note => {
    // La note apparaît tout de suite, sans recharger le lieu.
    vueLieu.notes.unshift(note);
    brouillons.delete(vueLieu.lieu.id);
    journal.close();
    message.textContent = 'Note enregistrée dans ton journal.';
  });

  preparerFormulaire(signalement, 'api/signalements.php', reponse => {
    $('#titre-signalement').textContent = 'Signalement envoyé';
    $('#statut-signalement').textContent = reponse.statut === 'EN_ATTENTE' ? 'En attente' : reponse.statut;
    $('#formulaire-signalement').hidden = true;
    $('#confirmation').hidden = false;
    signalement.classList.add('confirme');
    requestAnimationFrame(() => $('#confirmation button').focus());
  });
}

document.addEventListener('DOMContentLoaded', () => {
  initialiserVisite();
  initialiserJournal();
});


import { activerAnimations, animerDansLieu } from './animations.js';


  activerAnimations();
