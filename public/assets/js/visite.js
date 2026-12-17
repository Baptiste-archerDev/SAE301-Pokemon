import { afficherLieu, afficherGuide } from './scene.js';
import { ouvrirFiche } from './pokedex.js';

// Le même lieu produit une épingle et une ligne de la liste.
function afficherCarte(lieux, visite, choisirLieu) {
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
        const libelle = lieu.verrouille ? 'Lieu inconnu · Verrouillé' : lieu.nom + (etat ? ' · ' + etat : '');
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
    // Le serveur indique si la grotte est accessible pour cette visite.
    const grotte = lieux.find(lieu => lieu.grotte);
    let etape = '';
    if (visite.total === 9) etape = ' · Pokédex complet';
    else if (grotte) etape = grotte.verrouille ? ' · Grotte verrouillée' : ' · Grotte ouverte';
    document.querySelector('#avancement').textContent = visite.ordinaires + ' / 8 découvertes ordinaires' + etape;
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

  // On ne lance pas une deuxième visite si le joueur clique deux fois.
  async function executer(action) {
    if (enCours) return;
    enCours = true;
    try {
      await action();
    } catch (erreur) {
      $('#message-visite').textContent = erreur.statut ? erreur.message : 'Impossible de joindre le serveur. Réessaie.';
      $('#erreur-visite').showModal();
    } finally {
      enCours = false;
    }
  }

  // On utilise les trois compagnons et le tirage shiny reçus du serveur.
  function afficherChoix(visite) {
    $('#version-choisie').textContent = 'Version ' + visite.mode;
    compagnonId = null;
    confirmer.disabled = true;
    for (const ancienne of $$('.carte-compagnon', liste)) ancienne.remove();

    for (const compagnon of visite.choix) {
      const carte = modele('compagnon');
      $('img', carte).src = compagnon.image;
      $('.nom-compagnon', carte).textContent = compagnon.nom + (compagnon.shiny ? ' ★' : '');
      $('.type-compagnon', carte).textContent = compagnon.type;
      carte.onclick = () => {
        if (enCours) return;
        compagnonId = compagnon.id;
        for (const bouton of $$('.carte-compagnon', liste)) {
          bouton.setAttribute('aria-pressed', String(bouton === carte));
        }
        confirmer.disabled = false;
      };
      liste.append(carte);
    }
    selection.hidden = false;
    $('.carte-compagnon', liste).focus();
  }

  const boutonMoment = $('#moment');
  let moment;
  let lieuActif;

  function reglerMoment(valeur) {
    moment = valeur;
    $('#carte').classList.toggle('nuit', moment === 'Nuit');
    boutonMoment.textContent = moment === 'Jour' ? 'Passer à la nuit' : 'Revenir au jour';
  }

  boutonMoment.onclick = () => executer(async () => {
    const demande = { moment: moment === 'Jour' ? 'Nuit' : 'Jour' };
    // Sans identifiant de lieu, le serveur renvoie la carte.
    if (!$('#scene').hidden) demande.lieu_id = lieuActif;
    const resultat = await appelApi('api/moment.php', {
      method: 'POST',
      body: JSON.stringify(demande)
    });
    reglerMoment(resultat.visite.moment);
    if (resultat.lieux) {
      afficherCarte(resultat.lieux, resultat.visite, choisirLieu);
    } else if (!$('#scene').hidden) {
      // Ne pas rouvrir le lieu si le joueur est revenu à la carte.
      const affiche = await presenterScene(resultat);
      if (!affiche && !$('#scene').hidden) {
        $('#retour-carte').click();
        $('#etat-scene').textContent = 'Décor indisponible. Rouvre le lieu pour réessayer.';
      }
    }
  });

  function afficherBilan(progression) {
    $('#bilan-visite').textContent = 'Version ' + progression.mode + ' · ' + progression.compagnon.nom
      + ' · Pokémon découverts : ' + progression.total + ' / 9';
  }

  function presenterScene(scene) {
    return afficherLieu(scene, rencontre => {
      ouvrirFiche(rencontre.pokemon, scene, async ajout => {
        afficherBilan(ajout.visite);
        if (!$('#scene').hidden && lieuActif === scene.lieu.id && moment === scene.visite.moment) {
          afficherGuide(ajout.visite.compagnon, scene.anecdote, ajout.conseil, true);
        }
        // Le serveur décide des lieux vus et du déverrouillage de la grotte.
        try {
          const carte = await appelApi('api/carte.php');
          afficherCarte(carte.lieux, carte.visite, choisirLieu);
        } catch {
          $('#bilan-visite').textContent += ' · Découverte enregistrée, carte à actualiser.';
        }
      });
    });
  }

  function choisirLieu(lieu) {
    executer(async () => {
      // Le serveur vérifie aussi le verrou de la grotte.
      const scene = await appelApi('api/lieu.php?id=' + lieu.id);
      reglerMoment(scene.visite.moment);
      if (await presenterScene(scene)) lieuActif = lieu.id;
    });
  }

  async function afficherVisite(visite) {
    if (!visite.compagnon) {
      accueil.hidden = true;
      afficherChoix(visite);
      return;
    }

    // Conserver l’écran précédent si la carte ne peut pas être chargée.
    const carte = await appelApi('api/carte.php');
    const progression = carte.visite;
    afficherCarte(carte.lieux, progression, choisirLieu);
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
      await afficherVisite(visite);
    } catch (erreur) {
      if (erreur.statut === 401) {
        // La visite a expiré depuis l'ouverture de l'accueil.
        reprendre.hidden = true;
        $('#ancienne-visite').hidden = true;
      }
      throw erreur;
    }
  });

  confirmer.onclick = () => executer(async () => {
    const visite = await envoyerVisite({ action: 'confirmer', compagnon_id: compagnonId });
    await afficherVisite(visite);
  });

  retour.onclick = () => executer(async () => {
    garderAcces({});
    selection.hidden = true;
    accueil.hidden = false;
    reprendre.hidden = true;
    $('.version-link', accueil).focus();
    await verifierSauvegarde();
  });

  executer(verifierSauvegarde);
}

document.addEventListener('DOMContentLoaded', () => initialiserVisite());
