import { animerDansLieu } from './animations.js';

// La visite fournit le lieu et la rencontre correspondant au moment choisi.
const element = id => document.getElementById(id);
const scene = element('scene');
const etat = element('etat-scene');
let demande = 0;
let origine;

function reglerDescription(ouverte) {
    element('description').hidden = !ouverte;
    element('deplier').setAttribute('aria-expanded', String(ouverte));
}

// Les répliques viennent de la visite, sans recopier les textes du serveur.
export function afficherGuide(compagnon, anecdote, conseil, decouvert) {
    const guide = element('guide-scene');
    const bouton = element('dialogue');
    guide.hidden = !compagnon || (!anecdote && !conseil);
    if (guide.hidden) return;

    element('nom-guide').textContent = compagnon.nom;
    const portrait = element('portrait-guide');
    portrait.hidden = !compagnon.image;
    if (compagnon.image) animerDansLieu(portrait, compagnon.image);

    function parler(montrerConseil) {
        element('replique').textContent = montrerConseil ? conseil : anecdote;
        bouton.setAttribute('aria-label', montrerConseil ? 'Voir l’anecdote' : 'Voir le conseil');
        bouton.onclick = () => parler(!montrerConseil);
    }

    bouton.hidden = !anecdote || !conseil || anecdote === conseil;
    parler(Boolean(conseil && (decouvert || !anecdote)));
}

export async function afficherLieu(donnees, observer) {
    const { lieu, visite, rencontre, anecdote, conseil } = donnees;
    // Ignorer les images d'une demande précédente si le lieu change entre-temps.
    const numero = ++demande;
    const depart = document.activeElement;
    const fond = new Image();
    const pokemon = new Image();
    fond.id = 'decor';
    fond.alt = lieu.nom + ' · ' + visite.moment;
    if (lieu.image.startsWith('/assets/images/lieux/') && lieu.image.endsWith('.webp')) {
        const base = lieu.image.slice(0, -5);
        fond.sizes = 'max(100vw, 150vh)';
        fond.srcset = base + '-640.webp 640w, ' + base + '-960.webp 960w, ' + base + '.webp 1440w';
    }
    fond.src = lieu.image;
    pokemon.alt = '';
    pokemon.src = rencontre.pokemon.image;
    etat.textContent = 'Chargement du lieu…';
    try {
        await Promise.all([fond.decode(), pokemon.decode()]);
    } catch {
        if (numero !== demande) return false;
        etat.textContent = '';
        if (!scene.hidden) element('retour-carte').click();
        const erreur = new Error('Impossible de charger les images du lieu.');
        erreur.image = true;
        throw erreur;
    }
    if (numero !== demande) return false;

    const entree = scene.hidden;
    if (entree) origine = depart;
    element('decor').replaceWith(fond);
    const bouton = element('rencontre');
    animerDansLieu(pokemon, rencontre.pokemon.image);
    bouton.replaceChildren(pokemon);
    bouton.setAttribute('aria-label', 'Observer ' + rencontre.pokemon.nom);
    bouton.disabled = typeof observer !== 'function';
    bouton.onclick = bouton.disabled ? null : () => observer(rencontre);
    scene.dataset.decor = lieu.image.split('/').pop().split('.')[0];
    scene.classList.toggle('nuit', visite.moment === 'Nuit');
    scene.classList.toggle('sans-nuit', !lieu.nuitIllustree);
    const types = { foret: 'Forêt', desert: 'Désert', mont: 'Montagne', volucite: 'Ville' };
    const decor = scene.dataset.decor.split('-')[0];
    element('type-lieu').textContent = lieu.grotte ? 'Grotte' : types[decor] || 'Lieu';
    element('nom-lieu').textContent = lieu.nom;
    element('description').textContent = lieu.description;
    reglerDescription(false);
    afficherGuide(visite.compagnon, anecdote, conseil, rencontre.decouvert);
    const carte = element('carte');
    if (carte) carte.hidden = true;
    scene.hidden = false;
    etat.textContent = visite.moment + ' · ' + rencontre.pokemon.nom;
    if (entree) (bouton.disabled ? element('retour-carte') : bouton).focus();
    // Le journal et le signalement (visite.js) ont besoin du lieu et des notes reçus.
    document.dispatchEvent(new CustomEvent('lieu-affiche', { detail: donnees }));
    return true;
}

element('deplier').onclick = () => reglerDescription(element('description').hidden);
element('retour-carte').onclick = () => {
    demande++;
    scene.hidden = true;
    etat.textContent = '';
    const carte = element('carte');
    if (carte) carte.hidden = false;
    // Après un ajout, la carte contient de nouveaux boutons avec les mêmes identifiants.
    (element(origine?.id) || origine)?.focus();
};
