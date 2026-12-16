// La visite fournit le lieu et la rencontre correspondant au moment choisi.
const element = id => document.getElementById(id);
const scene = element('scene');
const etat = element('etat-scene');
let demande = 0;
let origine;

function reglerDescription(ouverte) {
    element('description').hidden = !ouverte;
    element('deplier').setAttribute('aria-expanded', String(ouverte));
    element('deplier').textContent = ouverte ? 'Masquer la description' : 'Voir la description';
}

export async function afficherLieu({ lieu, visite, rencontre }, observer) {
    // Ignorer les images d'une demande précédente si le lieu change entre-temps.
    const numero = ++demande;
    const depart = document.activeElement;
    const fond = new Image();
    const pokemon = new Image();
    fond.id = 'decor';
    fond.alt = lieu.nom + ' · ' + visite.moment;
    if (lieu.image.startsWith('/assets/images/lieux/') && lieu.image.endsWith('.webp')) {
        const base = lieu.image.slice(0, -5);
        fond.sizes = 'min(100vw, 96vh, 1200px)';
        fond.srcset = base + '-640.webp 640w, ' + base + '-960.webp 960w, ' + base + '.webp 1440w';
    }
    fond.src = lieu.image;
    pokemon.alt = '';
    pokemon.src = rencontre.pokemon.image;
    etat.textContent = 'Chargement du lieu…';
    try {
        await Promise.all([fond.decode(), pokemon.decode()]);
    } catch {
        if (numero === demande) etat.textContent = 'Image indisponible. Réessaie.';
        return false;
    }
    if (numero !== demande) return false;

    const entree = scene.hidden;
    if (entree) origine = depart;
    element('decor').replaceWith(fond);
    const bouton = element('rencontre');
    bouton.replaceChildren(pokemon);
    bouton.setAttribute('aria-label', 'Observer ' + rencontre.pokemon.nom);
    bouton.disabled = typeof observer !== 'function';
    bouton.onclick = bouton.disabled ? null : () => observer(rencontre);
    scene.dataset.decor = lieu.image.split('/').pop().split('.')[0];
    scene.classList.toggle('nuit', visite.moment === 'Nuit');
    element('nom-lieu').textContent = lieu.nom;
    element('description').textContent = lieu.description;
    reglerDescription(false);
    const carte = element('carte');
    if (carte) carte.hidden = true;
    scene.hidden = false;
    etat.textContent = visite.moment + ' · ' + rencontre.pokemon.nom;
    if (entree) (bouton.disabled ? element('retour-carte') : bouton).focus();
    return true;
}

element('deplier').onclick = () => reglerDescription(element('description').hidden);
element('retour-carte').onclick = () => {
    demande++;
    scene.hidden = true;
    etat.textContent = '';
    const carte = element('carte');
    if (carte) carte.hidden = false;
    origine?.focus();
};
