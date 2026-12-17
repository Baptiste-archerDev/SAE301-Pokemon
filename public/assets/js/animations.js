// Les boutons sont créés après le chargement de la page.
const cible = '.carte-compagnon, #rencontre';
const reduire = window.matchMedia('(prefers-reduced-motion: reduce)');
const enCours = new Map();

function arreter(image) {
    const animation = enCours.get(image);
    if (!animation) return;
    clearTimeout(animation.fin);
    enCours.delete(image);
    image.removeEventListener('error', animation.erreur);
    image.src = animation.original;
}

function jouer(bouton) {
    if (reduire.matches) return;
    const image = bouton.querySelector('img');
    if (!image || enCours.has(image)) return;

    // On garde la version normale ou shiny choisie par le serveur.
    const original = image.getAttribute('src');
    const nom = original?.match(/(?:^|\/)(?:compagnons|pokemons)\/([a-z-]+)\.webp$/);
    if (!nom) return;

    const erreur = () => arreter(image);
    const fin = setTimeout(erreur, 1600);
    enCours.set(image, { original, fin, erreur });
    image.addEventListener('error', erreur);
    image.src = '/assets/images/animations/' + nom[1] + '-survol.webp';
}

export function activerAnimations() {
    // Les liens Noir et Blanc ont déjà leur animation dans style.css.
    for (const type of ['pointerover', 'focusin', 'pointerout', 'focusout']) {
        document.addEventListener(type, evenement => {
            const bouton = evenement.target.closest(cible);
            if (!bouton || bouton.contains(evenement.relatedTarget)) return;
            if (type === 'pointerout' || type === 'focusout') {
                arreter(bouton.querySelector('img'));
            } else if (type === 'pointerover' || bouton.matches(':focus-visible')) {
                jouer(bouton);
            }
        });
    }

    // Si le réglage change, on remet tout de suite les images fixes.
    reduire.addEventListener('change', () => {
        for (const image of enCours.keys()) arreter(image);
    });
}
