// Les boutons sont créés après le chargement de la page.
const cible = '.carte-compagnon';
const reduire = window.matchMedia('(prefers-reduced-motion: reduce)');
const enCours = new Map();

// Dans les lieux, les WebP de repos bouclent sans survol.
// Si le sprite est absent ou si les animations sont réduites, garder l'image de l'API.
const retours = new WeakMap();

export function animerDansLieu(image, source, action = 'repos', duree = 0) {
    clearTimeout(retours.get(image));
    image.dataset.original = source;
    const nom = source.match(/(?:^|\/)(?:compagnons|pokemons)\/([a-z-]+)\.webp$/);
    const fichier = nom && !reduire.matches
        ? '/assets/images/animations/' + nom[1] + '-' + action + '.webp'
        : source;
    if (duree && !reduire.matches) {
        retours.set(image, setTimeout(() => animerDansLieu(image, source), duree));
    }
    if (image.getAttribute('src') === fichier) return;
    image.onerror = () => {
        if (image.getAttribute('src') !== source) image.src = source;
        else if (image.id !== '' && image.id.startsWith('portrait-')) image.hidden = true;
    };
    image.src = fichier;
}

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
        for (const image of document.querySelectorAll('#scene img[data-original], #portrait-carte[data-original]')) {
            animerDansLieu(image, image.dataset.original);
        }
    });
}
