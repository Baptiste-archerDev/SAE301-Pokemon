export const trouver = (selecteur, parent = document) => parent.querySelector(selecteur);
export const tous = (selecteur, parent = document) => [...parent.querySelectorAll(selecteur)];

export function modele(nom) {
    return trouver('#modele-' + nom).content.firstElementChild.cloneNode(true);
}

export async function requete(route, donnees = null, entetes = {}, signal = null) {
    const options = { method: donnees === null ? 'GET' : 'POST', signal, headers: { ...entetes } };
    if (donnees !== null) {
        options.headers['X-PokeSafari'] = '1';
        if (donnees instanceof FormData) {
            options.body = donnees;
        } else {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(donnees);
        }
    }
    let reponse;
    try {
        reponse = await fetch('/api/' + route, options);
    } catch (erreur) {
        if (erreur.name === 'AbortError') throw erreur;
        throw new Error('Connexion interrompue. Vérifie le réseau et réessaie.');
    }
    const resultat = await reponse.json().catch(() => null);
    if (!resultat || !reponse.ok) {
        const erreur = new Error(resultat?.erreur ?? 'Réponse du serveur indisponible.');
        erreur.statut = reponse.status;
        throw erreur;
    }
    return resultat;
}

export function dateFrancaise(date) {
    return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(date));
}
