import { trouver, tous, modele, dateFrancaise } from './outils-admin.js';

export function montrerStatistiques({ modes, visites, frequentes }) {
    for (const [mode, nombre] of Object.entries(modes)) {
        const nom = mode.toLowerCase();
        trouver('#nombre-' + nom).textContent = nombre;
        const barre = trouver('#barre-' + nom);
        barre.max = Math.max(1, modes.Noir, modes.Blanc);
        barre.value = nombre;
    }
    const premieres = frequentes.filter(p => p.nombre === frequentes[0].nombre);
    trouver('#plus-frequente').textContent = premieres.map(p => p.nom).join(', ') || 'Aucune découverte';
    trouver('#frequences').hidden = !frequentes.length;
    const classement = trouver('#frequences ol');
    classement.replaceChildren();
    for (const p of frequentes) {
        const ligne = document.createElement('li');
        ligne.textContent = p.nom + ' · N° ' + p.numero_pokedex + ' · ' + p.nombre;
        classement.append(ligne);
    }
    const liste = trouver('#visites tbody');
    liste.replaceChildren();
    trouver('#visites table').hidden = !visites.length;
    trouver('#visites p').hidden = Boolean(visites.length);
    for (const visite of visites) {
        const ligne = modele('visite');
        const [date, mode, progression, lieux] = tous('td', ligne);
        date.textContent = dateFrancaise(visite.date);
        mode.textContent = visite.mode;
        progression.textContent = visite.total + '/9';
        lieux.textContent = visite.lieux.map(l => l.nom + ' (' + l.nombre + ')').join(', ') || 'Aucun';
        liste.append(ligne);
    }
}

export function montrerSignalements(signalements, traiter) {
    const liste = trouver('#liste-signalements');
    liste.replaceChildren();
    const vide = trouver('#aucun-signalement');
    vide.hidden = Boolean(signalements.length);
    vide.textContent = 'Aucun signalement ' + ({ EN_ATTENTE: 'en attente.', VALIDE: 'validé.', REFUSE: 'refusé.' })[trouver('#statut').value];
    for (const signalement of signalements) {
        const ligne = modele('signalement');
        ligne.dataset.etat = signalement.statut;
        trouver('h2', ligne).textContent = signalement.lieu === 'Forêt d’Empoigne'
            ? signalement.lieu + ' · La clairière' : signalement.lieu;
        trouver('strong', ligne).textContent = ({ EN_ATTENTE: 'En attente', VALIDE: 'Validé', REFUSE: 'Refusé' })[signalement.statut];
        trouver('.texte', ligne).textContent = signalement.texte;
        trouver('time', ligne).dateTime = signalement.date;
        trouver('time', ligne).textContent = dateFrancaise(signalement.date);
        if (signalement.statut === 'EN_ATTENTE') {
            for (const bouton of tous('button', ligne)) {
                bouton.addEventListener('click', () => traiter(signalement.id, bouton.dataset.statut));
            }
        } else {
            trouver('.boutons', ligne).hidden = true;
            trouver('.consigne', ligne).textContent = signalement.statut === 'VALIDE'
                ? 'Signalement validé après correction.' : 'Signalement refusé.';
        }
        liste.append(ligne);
    }
}
