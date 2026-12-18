// PokéSafari · Pokédex : recherche, filtre par type et pagination (B2 · P1).
// Les fiches viennent de GET api/pokedex.php?q=...&type=... (découvertes de la visite active).
// $, $$, modele (commun.js) et appelApi (api.js) sont chargés avant ce module.

const TOTAL = 9;
const ATTENTE = 260; // ms entre la dernière touche et l'envoi de la recherche

const panneau = $('#pokedex');
const ouvrir = $('#ouvrir-pokedex');
const recherche = $('#recherche');
const champ = recherche.elements.q;
const filtrer = $('#filtrer');
const listeTypes = $('#liste-types');
const collection = $('#collection');
const resultats = $('#resultats');
const pagination = $('#pagination');
const avant = $('#avant');
const apres = $('#apres');
const ficheDialog = $('#fiche');
const fermerFiche = $('#fermer-fiche');
// Même seuil que fenetres.css : 2 colonnes, donc 6 cases puis 3.
const telephone = matchMedia('(max-width: 680px)');
const superpose = matchMedia('(max-width: 960px), (max-aspect-ratio: 11/10)');

let selection = ''; // type choisi, vide = tous les types
let resultat = null; // dernière réponse de l'API
let page = 1;
let minuterie;
let controleur;
let demande = 0;
let typesAffiches = '';
let declencheur = null; // case qui a ouvert la fiche

// ---------- Écriture en majuscules pixel ----------

// Dans Press Start 2P, les capitales accentuées (É, È…) sont dessinées plus petites
// et ressemblent à des minuscules. La maquette écrit donc « POKEDEX » sans accent.
// On affiche la version sans accent et on garde le texte exact pour les lecteurs d'écran.
function sansAccent(texte) {
    return texte.normalize('NFD').replace(/\p{M}/gu, '');
}

function ecrireEnMajuscules(element, texte = element.textContent.trim()) {
    const visible = document.createElement('span');
    const lecteur = document.createElement('span');
    visible.setAttribute('aria-hidden', 'true');
    visible.textContent = sansAccent(texte).toUpperCase();
    lecteur.className = 'lecteur';
    lecteur.textContent = texte;
    element.replaceChildren(visible, lecteur);
}

for (const element of $$('[data-majuscules]')) ecrireEnMajuscules(element);

// « Électrik » → assets/images/types/electrik.svg (icônes pixel du kit UI)
function iconeType(type) {
    return 'assets/images/types/' + sansAccent(type).toLowerCase() + '.svg';
}

// ---------- Fiche Pokémon ----------

export function ouvrirFiche(pokemon, scene = null, actualiser = null) {
    const article = modele('fiche');
    const ajouter = $('.ajouter', article);
    // Le décor dépend de l'écran visible, le retour dépend du bouton utilisé.
    ficheDialog.classList.toggle('depuis-scene', !$('#scene').hidden);
    replierPokedex(false);
    fermerFiche.textContent = scene ? 'Revenir au lieu' : 'Au Pokédex';
    if (scene) declencheur = $('#rencontre');
    $('.miniature', article).src = pokemon.image;
    $('.portrait', ficheDialog).src = pokemon.image;
    ecrireEnMajuscules($('.etiquette', article), 'N° ' + pokemon.numero + ' · ' + pokemon.types.join(' / '));
    $('h2', article).textContent = pokemon.nom;
    $('.texte-fiche', article).textContent = pokemon.description;
    function marquerDecouvert() {
        $('.icone', ajouter).src = 'assets/images/interface/icone-valide.svg';
        $('span', ajouter).textContent = 'Déjà découvert';
        ajouter.classList.add('valide');
        ajouter.disabled = true;
    }

    if (!scene || scene.rencontre.decouvert) {
        marquerDecouvert();
    } else {
        ajouter.onclick = async () => {
            if (ajouter.disabled) return;
            ajouter.disabled = true;
            const erreur = $('.erreur', article);
            erreur.textContent = '';
            let ajout;
            try {
                ajout = await appelApi('api/decouvertes.php', {
                    method: 'POST',
                    body: JSON.stringify({ lieu_id: scene.lieu.id, rencontre_id: scene.rencontre.id })
                });
            } catch (e) {
                erreur.textContent = e.statut ? e.message : 'Connexion interrompue. Réessaie.';
                ajouter.disabled = false;
                return;
            }
            // Le serveur confirme aussi les doublons, sans incrémenter le compteur.
            scene.rencontre.decouvert = true;
            marquerDecouvert();
            if (!panneau.hidden) charger();
            await actualiser(ajout);
        };
    }
    $('.details-fiche', ficheDialog).replaceChildren(article);
    ficheDialog.showModal();
    fermerFiche.focus();
}

function quitterFiche() {
    ficheDialog.close();
    // Restaurer la collection sans réinitialiser la recherche ni la pagination.
    if (declencheur && panneau.contains(declencheur)) {
        panneau.hidden = false;
        ouvrir.setAttribute('aria-expanded', 'true');
        appliquerInert();
    }
    const cible = declencheur?.isConnected && !declencheur.closest('[hidden]') ? declencheur : ouvrir;
    declencheur = null;
    cible.focus({ preventScroll: true });
}

fermerFiche.addEventListener('click', quitterFiche);
ficheDialog.addEventListener('cancel', evenement => {
    evenement.preventDefault();
    quitterFiche();
});

// ---------- Compteur et cases ----------

function afficherCompteur(nombre) {
    const visible = document.createElement('span');
    const lecteur = document.createElement('span');
    visible.setAttribute('aria-hidden', 'true');
    visible.textContent = nombre + '/' + TOTAL;
    lecteur.className = 'lecteur';
    lecteur.textContent = nombre + (nombre > 1 ? ' découvertes' : ' découverte') + ' sur ' + TOTAL;
    $('#compteur').replaceChildren(visible, lecteur);
}

function filtreActif() {
    return selection !== '' || champ.value.trim() !== '';
}

function creerCase(pokemon) {
    // Case inconnue : aucun nom, numéro, image ni texte alternatif dans le DOM
    if (!pokemon) return modele('inconnu');
    const element = modele('case');
    const bouton = $('button', element);
    $('img', element).src = pokemon.image;
    $('span', element).textContent = pokemon.nom;
    bouton.addEventListener('click', () => {
        declencheur = bouton;
        ouvrirFiche(pokemon);
    });
    return element;
}

function afficherCases() {
    if (!resultat) return;
    const fiches = [...resultat.fiches];
    const filtre = filtreActif();
    // Sans filtre, les cases « ? » complètent la collection jusqu'à 9.
    if (!filtre) {
        while (fiches.length < TOTAL) fiches.push(null);
    }

    // 9 cases par page sur ordinateur, 6 puis 3 sur téléphone.
    const taille = telephone.matches ? 6 : TOTAL;
    const pages = Math.max(1, Math.ceil(fiches.length / taille));
    page = Math.min(Math.max(page, 1), pages);

    collection.replaceChildren(...fiches.slice((page - 1) * taille, page * taille).map(creerCase));
    collection.hidden = fiches.length === 0;
    afficherCompteur(resultat.total);

    // Message visible quand rien ne correspond, sinon annonce discrète pour les lecteurs d'écran.
    resultats.classList.toggle('lecteur', fiches.length > 0);
    resultats.hidden = !filtre && fiches.length > 0;
    if (fiches.length === 0) {
        resultats.textContent = selection && !champ.value.trim()
            ? 'Aucun Pokémon découvert de ce type.'
            : 'Aucun résultat pour cette recherche.';
    } else {
        resultats.textContent = fiches.length + (fiches.length > 1 ? ' Pokémon trouvés' : ' Pokémon trouvé');
    }

    pagination.hidden = pages <= 1;
    // Un aria-label est ignoré sur un simple span : on donne un texte réservé aux lecteurs d'écran.
    const lecteur = document.createElement('span');
    lecteur.className = 'lecteur';
    lecteur.textContent = 'Page ' + page + ' sur ' + pages;
    const visible = document.createElement('span');
    visible.setAttribute('aria-hidden', 'true');
    visible.textContent = page + ' / ' + pages;
    $('#numero-page').replaceChildren(lecteur, visible);
    // Le bouton désactivé perd le focus : on le donne à l'autre flèche.
    const retenir = document.activeElement;
    avant.disabled = page === 1;
    apres.disabled = page === pages;
    if (retenir === avant && avant.disabled) apres.focus();
    if (retenir === apres && apres.disabled) avant.focus();
}

function changerPage(pas) {
    page += pas;
    afficherCases();
}

// ---------- Menu des types ----------

function libelleFiltre() {
    const icone = $('img', filtrer);
    icone.hidden = selection === '';
    if (selection) icone.src = iconeType(selection);
    $('span', filtrer).textContent = selection || 'Tous les types';
}

function afficherTypes(types) {
    const liste = [...types].sort((a, b) => a.localeCompare(b, 'fr'));
    // On garde les boutons existants si la liste n'a pas changé (le focus reste en place).
    if (liste.join('|') === typesAffiches) {
        for (const bouton of $$('button', listeTypes)) {
            bouton.setAttribute('aria-pressed', String(bouton.dataset.type === selection));
        }
        return;
    }
    typesAffiches = liste.join('|');
    listeTypes.replaceChildren();
    for (const type of ['', ...liste]) {
        const bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.dataset.type = type;
        bouton.setAttribute('aria-pressed', String(type === selection));
        if (type) {
            const icone = new Image(16, 16);
            icone.src = iconeType(type);
            icone.alt = '';
            bouton.append(icone);
        }
        bouton.append(type || 'Tous les types');
        bouton.addEventListener('click', () => {
            selection = type;
            libelleFiltre();
            fermerTypes();
            charger();
        });
        listeTypes.append(bouton);
    }
}

function ouvrirTypes() {
    listeTypes.hidden = false;
    filtrer.setAttribute('aria-expanded', 'true');
    ($('[aria-pressed="true"]', listeTypes) ?? $('button', listeTypes))?.focus();
}

function fermerTypes(restaurer = true) {
    if (listeTypes.hidden) return;
    listeTypes.hidden = true;
    filtrer.setAttribute('aria-expanded', 'false');
    if (restaurer) filtrer.focus();
}

filtrer.addEventListener('click', () => (listeTypes.hidden ? ouvrirTypes() : fermerTypes()));

// Flèches haut et bas pour passer d'un type à l'autre (la liste boucle).
listeTypes.addEventListener('keydown', evenement => {
    if (!['ArrowDown', 'ArrowUp'].includes(evenement.key)) return;
    evenement.preventDefault();
    const boutons = $$('button', listeTypes);
    const index = boutons.indexOf(document.activeElement);
    const pas = evenement.key === 'ArrowDown' ? 1 : -1;
    boutons[(index + pas + boutons.length) % boutons.length].focus();
});

// Un clic en dehors du filtre referme le menu.
document.addEventListener('click', evenement => {
    if (!evenement.target.closest('.filtres')) fermerTypes(false);
});

// ---------- Recherche sur le serveur ----------

function afficherErreur(message) {
    resultat = null;
    collection.hidden = true;
    pagination.hidden = true;
    resultats.hidden = false;
    resultats.classList.remove('lecteur');
    resultats.textContent = message + ' ';
    const bouton = document.createElement('button');
    bouton.type = 'button';
    bouton.className = 'papier reessayer';
    bouton.textContent = 'Réessayer';
    bouton.addEventListener('click', charger);
    resultats.append(bouton);
}

async function charger() {
    clearTimeout(minuterie);
    // Une réponse plus ancienne ne doit jamais remplacer la plus récente : on l'annule.
    controleur?.abort();
    controleur = new AbortController();
    const numero = ++demande;
    const parametres = new URLSearchParams({ q: champ.value.trim(), type: selection });
    panneau.setAttribute('aria-busy', 'true');
    try {
        const reponse = await appelApi('api/pokedex.php?' + parametres, { signal: controleur.signal });
        if (numero !== demande) return;
        resultat = reponse;
        page = 1;
        afficherTypes(reponse.types);
        afficherCases();
    } catch (erreur) {
        if (erreur.name === 'AbortError' || numero !== demande) return;
        // Sans réponse du serveur, fetch renvoie une erreur sans statut.
        afficherErreur(erreur.statut ? erreur.message : 'Impossible de joindre le serveur.');
    } finally {
        if (numero === demande) panneau.removeAttribute('aria-busy');
    }
}

champ.addEventListener('input', () => {
    clearTimeout(minuterie);
    controleur?.abort();
    minuterie = setTimeout(charger, ATTENTE);
});

// Entrée lance la recherche tout de suite, sans recharger la page.
recherche.addEventListener('submit', evenement => {
    evenement.preventDefault();
    charger();
});

avant.addEventListener('click', () => changerPage(-1));
apres.addEventListener('click', () => changerPage(1));
// Rotation du téléphone ou fenêtre redimensionnée : on recalcule les pages.
telephone.addEventListener('change', afficherCases);

// ---------- Ouverture et repli du panneau ----------

function arrierePlan() {
    return $$('#exploration > :not(#pokedex):not(#fiche)');
}

function appliquerInert() {
    // Sur petit écran, le panneau recouvre la scène : le reste n'est plus atteignable.
    const bloquer = !panneau.hidden && superpose.matches;
    for (const bloc of arrierePlan()) bloc.inert = bloquer;
}

// Vider uniquement l'affichage local. La progression reste sur le serveur.
export function reinitialiserPokedex() {
    replierPokedex(false);
    demande++; // Ignorer toute réponse de la visite précédente.
    declencheur = null;
    page = 1;
    selection = '';
    recherche.reset();
    libelleFiltre();
    resultat = null;
    collection.replaceChildren();
    $('#compteur').replaceChildren();
    pagination.hidden = true;
    resultats.textContent = '';
}

function ouvrirPokedex() {
    if (!panneau.hidden) return;
    reinitialiserPokedex();
    resultats.hidden = false;
    resultats.classList.remove('lecteur');
    resultats.textContent = 'Chargement…';
    panneau.hidden = false;
    ouvrir.setAttribute('aria-expanded', 'true');
    appliquerInert();
    champ.focus({ preventScroll: true });
    charger();
}

function replierPokedex(restaurer = true) {
    if (panneau.hidden) return;
    clearTimeout(minuterie);
    controleur?.abort();
    fermerTypes(false);
    panneau.hidden = true;
    panneau.removeAttribute('aria-busy');
    ouvrir.setAttribute('aria-expanded', 'false');
    for (const bloc of arrierePlan()) bloc.inert = false;
    if (restaurer) ouvrir.focus({ preventScroll: true });
}

ouvrir.addEventListener('click', () => (panneau.hidden ? ouvrirPokedex() : replierPokedex()));
$('#replier').addEventListener('click', () => replierPokedex());
superpose.addEventListener('change', appliquerInert);

// ---------- Clavier : Échap ferme l'élément le plus haut ----------

document.addEventListener('keydown', evenement => {
    if (evenement.key !== 'Escape' || panneau.hidden) return;
    // Une <dialog> modale (fiche, journal…) se ferme toute seule
    if ($('dialog[open]')) return;
    evenement.preventDefault();
    if (!listeTypes.hidden) {
        fermerTypes();
    } else {
        replierPokedex();
    }
});
