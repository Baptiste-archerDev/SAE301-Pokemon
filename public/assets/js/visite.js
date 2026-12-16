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
