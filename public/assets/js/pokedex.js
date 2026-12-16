// PokéSafari · Pokédex et fiches, version locale (B1 · P0).
// Aucun appel réseau : les fiches viennent des exemples ci-dessous.
// L'API (GET /api/pokedex.php) remplacera ces exemples à l'étape B2.

const trouver = (selecteur, racine = document) => racine.querySelector(selecteur);
const tous = (selecteur, racine = document) => [...racine.querySelectorAll(selecteur)];
const modele = id => trouver('#modele-' + id).content.firstElementChild.cloneNode(true);

const TOTAL = 9;
const TYPES = ['Acier', 'Dragon', 'Électrik', 'Feu', 'Insecte', 'Normal', 'Roche', 'Spectre', 'Ténèbres', 'Vol'];

const panneau = trouver('#pokedex');
const ouvrir = trouver('#ouvrir-pokedex');
const ficheDialog = trouver('#fiche');
const fermerFiche = trouver('#fermer-fiche');
const filtrer = trouver('#filtrer');
const listeTypes = trouver('#liste-types');
const superpose = matchMedia('(max-width: 960px), (max-aspect-ratio: 11/10)');

// ---------- Écriture en majuscules pixel ----------

// Dans Press Start 2P, les capitales accentuées (É, È…) sont dessinées plus petites
// et ressemblent à des minuscules. La maquette écrit donc « POKEDEX » sans accent.
// On affiche la version sans accent et on garde le texte exact pour les lecteurs d'écran.
function majusculesPixel(texte) {
    return texte.normalize('NFD').replace(/\p{M}/gu, '').toUpperCase();
}

function ecrireEnMajuscules(element, texte = element.textContent.trim()) {
    const visible = document.createElement('span');
    const lecteur = document.createElement('span');
    visible.setAttribute('aria-hidden', 'true');
    visible.textContent = majusculesPixel(texte);
    lecteur.className = 'lecteur';
    lecteur.textContent = texte;
    element.replaceChildren(visible, lecteur);
}

for (const element of tous('[data-majuscules]')) ecrireEnMajuscules(element);

// Case qui a ouvert la fiche, pour lui rendre le focus à la fermeture
let declencheur = null;

// ---------- Exemples locaux ----------

// Image de remplacement en SVG (les sprites ne sont pas encore dans le dépôt)
function spriteLocal(couleur) {
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" shape-rendering="crispEdges">`
        + `<path fill="#472f1f" d="M5 2h6v1h2v2h1v6h-1v2h-2v1H5v-1H3v-2H2V5h1V3h2z"/>`
        + `<path fill="${couleur}" d="M5 3h6v1h2v1h0v6h-1v1h-1v1H5v-1H4v-1H3V5h1V4h1z"/>`
        + `<path fill="#fff4d9" d="M5 6h2v2H5zM9 6h2v2H9z"/></svg>`;
    return 'data:image/svg+xml,' + encodeURIComponent(svg);
}

const EXEMPLES = [
    { nom: 'Vipélierre', numero: 495, types: ['Plante'], compagnon: true, image: spriteLocal('#5f9b4d'), description: 'Compagnon de visite : il ne compte pas dans le Pokédex.' },
    { nom: 'Émolga', numero: 587, types: ['Électrik', 'Vol'], image: spriteLocal('#f2d24c'), description: 'Il plane entre les arbres de la clairière.' },
    { nom: 'Ponchiot', numero: 506, types: ['Normal'], image: spriteLocal('#c9a070'), description: 'Exemple local : fiche de test du Pokédex.' },
    { nom: 'Chacripan', numero: 509, types: ['Ténèbres'], image: spriteLocal('#7b5ea7'), description: 'Exemple local : fiche de test du Pokédex.' },
    { nom: 'Poichigeon', numero: 519, types: ['Normal', 'Vol'], image: spriteLocal('#9aa3ad'), description: 'Exemple local : fiche de test du Pokédex.' },
    { nom: 'Carabing', numero: 588, types: ['Insecte'], image: spriteLocal('#5a8fd0'), description: 'Exemple local : fiche de test du Pokédex.' },
    { nom: 'Nodulithe', numero: 524, types: ['Roche'], image: spriteLocal('#3d5a8a'), description: 'Exemple local : fiche de test du Pokédex.' },
    { nom: 'Funécire', numero: 607, types: ['Spectre', 'Feu'], image: spriteLocal('#eae6f2'), description: 'Exemple local : fiche de test du Pokédex.' },
    { nom: 'Tic', numero: 599, types: ['Acier'], image: spriteLocal('#a9b3bc'), description: 'Exemple local : fiche de test du Pokédex.' },
    { nom: 'Reshiram', numero: 643, types: ['Dragon', 'Feu'], legendaire: true, image: spriteLocal('#f4f1ea'), description: 'Exemple local : le légendaire de la grotte.' },
];

// ?exemple=0, 1 ou 9 dans l'adresse (1 par défaut, comme la maquette)
function exemplesDemandes() {
    const demande = Number(new URLSearchParams(location.search).get('exemple') ?? 1);
    const nombre = [0, 1, 9].includes(demande) ? demande : 1;
    // Le compagnon est toujours exclu du Pokédex
    return EXEMPLES.filter(pokemon => !pokemon.compagnon).slice(0, nombre);
}

// ---------- Fiche Pokémon ----------

export function ouvrirFicheLocale(pokemon) {
    const article = modele('fiche');
    const ajouter = trouver('.ajouter', article);
    for (const element of tous('[data-majuscules]', article)) ecrireEnMajuscules(element);
    fermerFiche.textContent = 'Au Pokédex';
    trouver('.miniature', article).src = pokemon.image;
    trouver('.portrait', ficheDialog).src = pokemon.image;
    ecrireEnMajuscules(trouver('.etiquette', article), 'N° ' + pokemon.numero + ' · ' + pokemon.types.join(' / '));
    trouver('h2', article).textContent = pokemon.nom;
    trouver('.texte-fiche', article).textContent = pokemon.description;
    // Ouverte depuis le Pokédex : la fiche est forcément déjà découverte
    trouver('.icone', ajouter).src = 'assets/images/interface/decouvert.webp';
    ecrireEnMajuscules(trouver('[data-majuscules]', ajouter), 'Déjà découvert');
    ajouter.classList.add('valide');
    ajouter.disabled = true;
    trouver('.details-fiche', ficheDialog).replaceChildren(article);
    ficheDialog.showModal();
    fermerFiche.focus();
}

fermerFiche.addEventListener('click', () => ficheDialog.close());

ficheDialog.addEventListener('close', () => {
    // Retour à la case qui a ouvert la fiche, sinon au bouton du Pokédex
    const cible = declencheur?.isConnected && !panneau.hidden ? declencheur : ouvrir;
    declencheur = null;
    cible.focus({ preventScroll: true });
});

// ---------- Grille des 9 cases ----------

function afficherCompteur(nombre) {
    const compteur = trouver('#compteur');
    const visible = document.createElement('span');
    const lecteur = document.createElement('span');
    visible.setAttribute('aria-hidden', 'true');
    visible.textContent = nombre + '/' + TOTAL;
    lecteur.className = 'lecteur';
    lecteur.textContent = nombre + (nombre > 1 ? ' découvertes' : ' découverte') + ' sur ' + TOTAL;
    compteur.replaceChildren(visible, lecteur);
}

export function afficherCasesLocales(fiches = []) {
    const collection = trouver('#collection');
    const liste = fiches.filter(pokemon => !pokemon.compagnon).slice(0, TOTAL);
    const decouvertes = liste.length;
    while (liste.length < TOTAL) liste.push(null);

    collection.replaceChildren();
    for (const pokemon of liste) {
        // Case inconnue : aucun nom, numéro, image ni texte alternatif dans le DOM
        if (!pokemon) {
            collection.append(modele('inconnu'));
            continue;
        }
        const element = modele('case');
        const bouton = trouver('button', element);
        trouver('img', element).src = pokemon.image;
        trouver('span', element).textContent = pokemon.nom;
        bouton.addEventListener('click', () => {
            declencheur = bouton;
            ouvrirFicheLocale(pokemon);
        });
        collection.append(element);
    }
    afficherCompteur(decouvertes);

    const resultats = trouver('#resultats');
    resultats.hidden = decouvertes > 0;
    resultats.textContent = decouvertes > 0 ? '' : 'Aucun Pokémon découvert pour le moment.';
}

// ---------- Ouverture et repli du panneau ----------

function arrierePlan() {
    return tous('#exploration > :not(#pokedex):not(#fiche)');
}

function appliquerInert() {
    const bloquer = !panneau.hidden && superpose.matches;
    for (const bloc of arrierePlan()) bloc.inert = bloquer;
}

export function ouvrirPokedex() {
    if (!panneau.hidden) return;
    panneau.hidden = false;
    ouvrir.setAttribute('aria-expanded', 'true');
    appliquerInert();
    trouver('input[name="q"]', panneau).focus({ preventScroll: true });
}

export function replierPokedex(restaurer = true) {
    if (panneau.hidden) return;
    fermerTypes(false);
    panneau.hidden = true;
    ouvrir.setAttribute('aria-expanded', 'false');
    for (const bloc of arrierePlan()) bloc.inert = false;
    if (restaurer) ouvrir.focus({ preventScroll: true });
}

ouvrir.addEventListener('click', () => (panneau.hidden ? ouvrirPokedex() : replierPokedex()));
trouver('#replier').addEventListener('click', () => replierPokedex());
superpose.addEventListener('change', appliquerInert);

// ---------- Menu des types (affichage seulement, filtrage à l'étape B2) ----------

function ouvrirTypes() {
    listeTypes.hidden = false;
    filtrer.setAttribute('aria-expanded', 'true');
    (trouver('[aria-pressed="true"]', listeTypes) ?? trouver('button', listeTypes)).focus();
}

function fermerTypes(restaurer = true) {
    if (listeTypes.hidden) return;
    listeTypes.hidden = true;
    filtrer.setAttribute('aria-expanded', 'false');
    if (restaurer) filtrer.focus();
}

function remplirTypes() {
    for (const libelle of ['Tous les types', ...TYPES]) {
        const bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.textContent = libelle;
        bouton.setAttribute('aria-pressed', String(libelle === 'Tous les types'));
        bouton.addEventListener('click', () => {
            for (const autre of tous('button', listeTypes)) autre.setAttribute('aria-pressed', 'false');
            bouton.setAttribute('aria-pressed', 'true');
            filtrer.textContent = libelle;
            fermerTypes();
        });
        listeTypes.append(bouton);
    }
}

filtrer.addEventListener('click', () => (listeTypes.hidden ? ouvrirTypes() : fermerTypes()));

// La recherche sera envoyée à l'API à l'étape B2 : pas de rechargement de page
trouver('#recherche').addEventListener('submit', evenement => evenement.preventDefault());

// ---------- Clavier : Échap ferme l'élément le plus haut ----------

document.addEventListener('keydown', evenement => {
    if (evenement.key !== 'Escape') return;
    // La fiche est une <dialog> modale : le navigateur la ferme lui-même
    if (ficheDialog.open) return;
    if (!listeTypes.hidden) {
        evenement.preventDefault();
        fermerTypes();
        return;
    }
    if (!panneau.hidden) {
        evenement.preventDefault();
        replierPokedex();
    }
});

remplirTypes();
afficherCasesLocales(exemplesDemandes());
