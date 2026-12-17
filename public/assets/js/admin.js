import { trouver, tous, requete, modele } from './outils-admin.js';
import { montrerSignalements, montrerStatistiques } from './suivi-admin.js';

const jeton = trouver('meta[name=jeton]').content;
const navigation = tous('aside nav a');
const lieu = trouver('#formulaire-lieu');
const associations = trouver('#formulaire-rencontres');
const fiche = trouver('#formulaire-fiche');
const confirmation = trouver('#formulaire-confirmation');
const mediatheque = trouver('#mediatheque');
const liste = trouver('#liste-lieux');
const suivi = trouver('#suivi');
let donnees;
let lieuActuel;
let ficheActuelle;
let rubrique;
let choisirImage;
let apresConfirmation;
let chargement = 0;
let attente = false;
let effacer;

function api(route, corps = null) {
    return requete('admin/' + route, corps, corps ? { 'X-CSRF-Token': jeton } : {});
}

function informer(texte) {
    clearTimeout(effacer);
    suivi.textContent = texte;
    suivi.classList.toggle('succes', texte !== 'Chargement…');
    if (texte) effacer = setTimeout(() => { suivi.textContent = ''; }, 4000);
}

function erreur(probleme, dialogue = null) {
    if (probleme.statut === 401) {
        location.assign('/admin/connexion.php');
        return;
    }
    if (dialogue?.open) {
        trouver('.erreur', dialogue).textContent = probleme.message;
    } else {
        trouver('#incident .erreur').textContent = probleme.message;
        trouver('#incident').hidden = false;
        trouver('#incident').scrollIntoView({ block: 'nearest' });
    }
}

async function envoyer(route, corps, succes, dialogue = null) {
    if (attente) return;
    attente = true;
    trouver('#incident').hidden = true;
    if (dialogue) trouver('.erreur', dialogue).textContent = '';
    const cible = dialogue ?? trouver('main');
    cible.setAttribute('aria-busy', 'true');
    try {
        const resultat = await api(route, corps);
        if (resultat.lieux) donnees = resultat;
        await succes(resultat);
        if (resultat.message) informer(resultat.message);
    } catch (probleme) {
        erreur(probleme, dialogue);
    } finally {
        cible.removeAttribute('aria-busy');
        attente = false;
    }
}

function remplir(selecteur, elements, identifiant, texte = element => element.nom) {
    selecteur.replaceChildren(...elements.map(element => new Option(texte(element), element.id)));
    if (elements.some(e => e.id === Number(identifiant))) selecteur.value = identifiant;
}

function nomLieu(l) {
    if (l.actif) return l.nom;
    return l.nom + (l.utilise ? ' · Archivé' : ' · Brouillon');
}

function nomFiche(p) {
    return p.nom + ' · N° ' + p.numero_pokedex;
}

function completer(formulaire, contenu) {
    formulaire.reset();
    for (const champ of formulaire.elements) {
        if (champ.name && contenu && champ.name in contenu) champ.value = contenu[champ.name] ?? '';
    }
    for (const bouton of tous('[data-image]', formulaire)) {
        apercu(bouton, formulaire.elements[bouton.dataset.image].value);
    }
}

function apercu(bouton, chemin) {
    const image = trouver('img', bouton);
    const champ = bouton.dataset.image;
    bouton.form.elements[champ].value = chemin;
    image.hidden = !chemin;
    if (chemin) image.src = chemin;
    else image.removeAttribute('src');
    bouton.title = 'Choisir ou importer une illustration';
}

function choisirIllustration(bouton) {
    const champ = bouton.dataset.image;
    const type = champ === 'image' ? 'pokemons' : 'lieux';
    const galerie = trouver('#images');
    galerie.classList.toggle('portraits', type === 'pokemons');
    galerie.replaceChildren();
    choisirImage = chemin => {
        apercu(bouton, chemin);
        mediatheque.close();
    };
    donnees.images[type].forEach((chemin, i) => {
        const option = modele('image');
        trouver('img', option).src = chemin;
        const nom = chemin.split('/').pop().replace('.webp', '').replaceAll('-', ' ');
        trouver('span', option).textContent = chemin.includes('/imports/') ? 'Import ' + (i + 1) : nom;
        option.setAttribute('aria-pressed', String(bouton.form.elements[champ].value === chemin));
        option.addEventListener('click', () => choisirImage(chemin));
        galerie.append(option);
    });
    trouver('#sans-nuit').hidden = champ !== 'image_nuit';
    trouver('#importer').value = '';
    trouver('.erreur', mediatheque).textContent = '';
    mediatheque.showModal();
    mediatheque.scrollTop = 0;
}
for (const bouton of tous('[data-image]')) {
    bouton.addEventListener('click', () => choisirIllustration(bouton));
}
trouver('#sans-nuit').addEventListener('click', () => choisirImage(''));
trouver('#importer').addEventListener('change', evenement => {
    const fichier = evenement.target.files[0];
    if (!fichier) return;
    const corps = new FormData();
    corps.set('action', 'importer');
    corps.set('image', fichier);
    envoyer('contenus.php', corps, resultat => {
        donnees.images.lieux.push(resultat.image);
        donnees.images.pokemons.push(resultat.image);
        choisirImage(resultat.image);
    }, mediatheque);
    evenement.target.value = '';
});

function confirmer(titre, description, valider, choix = null, libelle = nomLieu) {
    trouver('#titre-confirmation').textContent = titre;
    trouver('#avertissement').textContent = description;
    trouver('#remplacer').hidden = !choix?.length;
    trouver('#confirmer').hidden = !valider || choix?.length === 0;
    trouver('.erreur', confirmation).textContent = '';
    remplir(confirmation.elements.cible, choix ?? [], null, libelle);
    apresConfirmation = valider;
    trouver('#confirmation').showModal();
}
confirmation.addEventListener('submit', evenement => {
    evenement.preventDefault();
    if (apresConfirmation && !trouver('#confirmer').hidden) {
        apresConfirmation(Number(confirmation.elements.cible.value));
    }
});

// Un lieu nouvellement créé reste en brouillon jusqu'au remplacement explicite.
function afficherLieu(id = lieuActuel?.id) {
    lieuActuel = donnees.lieux.find(l => l.id === Number(id)) ?? donnees.lieux[0];
    remplir(liste, donnees.lieux, lieuActuel.id, nomLieu);
    liste.disabled = false;
    completer(lieu, lieuActuel);
    trouver('#categorie-lieu').hidden = true;
    trouver('#annuler-lieu').hidden = true;
    trouver('#publier-lieu').hidden = Boolean(lieuActuel.actif);
    trouver('#supprimer-lieu').hidden = !lieuActuel.actif && Boolean(lieuActuel.utilise);
    trouver('#associees').hidden = false;
    trouver('#sauver-lieu').textContent = 'Enregistrer les modifications';
    trouver('#nouveau-lieu').disabled = false;
}
liste.addEventListener('change', () => afficherLieu(liste.value));
trouver('#nouveau-lieu').addEventListener('click', () => {
    liste.replaceChildren(new Option('Nouveau lieu', ''));
    liste.disabled = true;
    completer(lieu, null);
    trouver('#nouveau-lieu').disabled = true;
    trouver('#associees').hidden = true;
    trouver('#categorie-lieu').hidden = false;
    trouver('#annuler-lieu').hidden = false;
    trouver('#supprimer-lieu').hidden = true;
    trouver('#publier-lieu').hidden = true;
    trouver('#sauver-lieu').textContent = 'Créer le brouillon';
    lieu.elements.nom.focus();
});
trouver('#annuler-lieu').addEventListener('click', () => afficherLieu());
lieu.addEventListener('submit', evenement => {
    evenement.preventDefault();
    const valeurs = Object.fromEntries(new FormData(lieu));
    valeurs.ressource = 'lieu';
    valeurs.action = liste.disabled ? 'creer' : 'modifier';
    if (!liste.disabled) valeurs.id = lieuActuel.id;
    envoyer('contenus.php', valeurs, resultat => afficherLieu(resultat.id));
});

function changerLieu() {
    const actif = Boolean(lieuActuel.actif);
    const choix = donnees.lieux.filter(l => Boolean(l.actif) !== actif && l.categorie === lieuActuel.categorie);
    let avertissement = 'Le lieu actuel sera archivé. Le nouveau reprendra ses rencontres et les anecdotes manquantes dans les deux versions.';
    if (!choix.length) avertissement = 'Crée d’abord un lieu de la même catégorie avec « Nouveau lieu + ».';
    confirmer('Remplacer « ' + lieuActuel.nom + ' »', avertissement, cible => {
        envoyer('contenus.php', {
            ressource: 'lieu', action: 'remplacer',
            id: actif ? lieuActuel.id : cible, remplacement_id: actif ? cible : lieuActuel.id,
        }, resultat => {
            afficherLieu(resultat.id);
            trouver('#confirmation').close();
        }, trouver('#confirmation'));
    }, choix);
}
trouver('#publier-lieu').addEventListener('click', changerLieu);
trouver('#supprimer-lieu').addEventListener('click', () => {
    if (lieuActuel.actif) return changerLieu();
    confirmer('Supprimer ce brouillon ?', lieuActuel.nom, () => {
        envoyer('contenus.php', { ressource: 'lieu', action: 'supprimer', id: lieuActuel.id }, () => {
            afficherLieu();
            trouver('#confirmation').close();
        }, trouver('#confirmation'));
    });
});

function afficherAnecdote() {
    const champs = associations.elements;
    const actuelle = donnees.anecdotes.find(a => a.lieu_id === Number(champs.lieu_id.value)
        && a.compagnon_id === Number(champs.compagnon_id.value));
    champs.texte.value = actuelle?.texte ?? '';
    trouver('#retirer-anecdote').hidden = !actuelle;
}

function choisirRencontres() {
    const champs = associations.elements;
    lieuActuel = donnees.lieux.find(l => l.id === Number(champs.lieu_id.value));
    const grotte = lieuActuel.categorie === 'Grotte';
    trouver('#choix-rencontres').hidden = grotte || !lieuActuel.actif;
    trouver('#choix-legendaire').hidden = !grotte || !lieuActuel.actif;
    trouver('#hors-ligne').hidden = Boolean(lieuActuel.actif);
    champs.mode.disabled = !lieuActuel.actif;
    const mode = champs.mode.value;
    for (const [champ, moment] of [['jour', 'Jour'], ['nuit', 'Nuit'], ['legendaire', 'Indifférent']]) {
        const actuelle = donnees.rencontres.find(r => r.lieu_id === lieuActuel.id && r.mode === mode && r.moment === moment);
        const fiches = donnees.fiches.filter(p => p.actif && (champ === 'legendaire'
            ? p.categorie === 'Légendaire' && p.nom === (mode === 'Noir' ? 'Zekrom' : 'Reshiram')
            : p.categorie === 'Ordinaire'));
        remplir(champs[champ], fiches, actuelle?.pokemon_id, p => {
            const doublon = fiches.some(autre => p.nom === autre.nom && p.id !== autre.id);
            return doublon ? nomFiche(p) + ' · #' + p.id : p.nom;
        });
    }
    afficherAnecdote();
}
function afficherRencontres() {
    const champs = associations.elements;
    remplir(champs.lieu_id, donnees.lieux, lieuActuel?.id, nomLieu);
    remplir(champs.compagnon_id, donnees.compagnons, champs.compagnon_id.value);
    choisirRencontres();
}
associations.elements.mode.addEventListener('change', choisirRencontres);
associations.elements.lieu_id.addEventListener('change', choisirRencontres);
associations.elements.compagnon_id.addEventListener('change', afficherAnecdote);
associations.addEventListener('submit', evenement => {
    evenement.preventDefault();
    const valeurs = Object.fromEntries(new FormData(associations));
    const anecdote = { compagnon_id: valeurs.compagnon_id, action: 'enregistrer', texte: valeurs.texte };
    if (!lieuActuel.actif) {
        envoyer('contenus.php', { ressource: 'anecdote', lieu_id: lieuActuel.id, ...anecdote }, afficherAnecdote);
        return;
    }
    const corps = { ressource: 'rencontres', action: 'remplacer', ...valeurs };
    if (valeurs.texte.trim() || !trouver('#retirer-anecdote').hidden) corps.anecdote = anecdote;
    envoyer('contenus.php', corps, afficherRencontres);
});
trouver('#retirer-anecdote').addEventListener('click', () => {
    confirmer('Supprimer l’anecdote ?', associations.elements.texte.value, () => {
        envoyer('contenus.php', { ressource: 'anecdote', action: 'supprimer',
            lieu_id: lieuActuel.id, compagnon_id: associations.elements.compagnon_id.value }, () => {
            afficherAnecdote();
            trouver('#confirmation').close();
        }, trouver('#confirmation'));
    });
});

function editerFiche(pokemon = null, lecture = false) {
    ficheActuelle = pokemon;
    completer(fiche, pokemon);
    trouver('#titre-fiche').textContent = lecture ? pokemon.nom : pokemon ? 'Modifier la fiche' : 'Ajouter une fiche';
    trouver('#champs-fiche').disabled = lecture;
    trouver('#sauver-fiche').hidden = lecture;
    fiche.elements.categorie.disabled = Boolean(pokemon);
    trouver('.erreur', fiche).textContent = '';
    trouver('#fiche').showModal();
    trouver('#fiche').scrollTop = 0;
}
function supprimerFiche(p) {
    const utilisee = donnees.rencontres.some(r => r.pokemon_id === p.id);
    const choix = utilisee ? donnees.fiches.filter(f => f.actif && f.id !== p.id && f.categorie === p.categorie
        && (p.categorie !== 'Légendaire' || f.nom === p.nom)) : null;
    let texte = p.decouvert ? 'Cette fiche restera dans les Pokédex existants.' : 'Cette fiche sera supprimée.';
    if (utilisee) texte += ' Choisis son remplacement pour toutes les rencontres concernées.';
    if (utilisee && !choix.length) texte = 'Prépare d’abord une autre fiche compatible avec cette rencontre.';
    confirmer((p.decouvert ? 'Désactiver ' : 'Supprimer ') + p.nom + ' ?', texte, cible => {
        const corps = { ressource: 'fiche', action: 'supprimer', id: p.id };
        if (utilisee) corps.remplacement_id = cible;
        envoyer('contenus.php', corps, () => {
            afficherFiches();
            trouver('#confirmation').close();
        }, trouver('#confirmation'));
    }, choix, nomFiche);
}
function afficherFiches() {
    const listeFiches = trouver('#liste-fiches');
    const types = new Set();
    listeFiches.replaceChildren();
    for (const p of donnees.fiches) {
        const ligne = modele('fiche');
        const categories = [p.type_principal, p.type_secondaire].filter(Boolean);
        categories.forEach(type => types.add(type));
        trouver('img', ligne).src = p.image;
        trouver('h2', ligne).textContent = p.nom + (p.actif ? '' : ' · Archivée');
        trouver('p', ligne).textContent = 'N° ' + p.numero_pokedex + '  ·  ' + categories.join(' / ');
        for (const bouton of tous('button', ligne)) {
            const action = bouton.dataset.action;
            bouton.hidden = !p.actif && action !== 'consulter';
            bouton.setAttribute('aria-label', bouton.textContent + ' la fiche de ' + p.nom);
            bouton.addEventListener('click', () => {
                if (action === 'supprimer') supprimerFiche(p);
                else editerFiche(p, action === 'consulter');
            });
        }
        listeFiches.append(ligne);
    }
    trouver('#types').replaceChildren(...Array.from(types, type => new Option(type, type)));
}
trouver('#nouvelle-fiche').addEventListener('click', () => editerFiche());
fiche.addEventListener('submit', evenement => {
    evenement.preventDefault();
    const valeurs = Object.fromEntries(new FormData(fiche));
    valeurs.ressource = 'fiche';
    valeurs.action = ficheActuelle ? 'modifier' : 'creer';
    if (ficheActuelle) valeurs.id = ficheActuelle.id;
    envoyer('contenus.php', valeurs, () => {
        trouver('#fiche').close();
        afficherFiches();
    }, trouver('#fiche'));
});

for (const bouton of tous('[data-fermer]')) {
    bouton.addEventListener('click', () => {
        if (!attente) bouton.closest('dialog').close();
    });
}
for (const dialogue of tous('dialog')) {
    dialogue.addEventListener('cancel', evenement => {
        if (attente) evenement.preventDefault();
    });
}

async function traiterSignalement(id, statut) {
    await envoyer('signalements.php', { id, statut }, async resultat => {
        trouver('#statut').value = resultat.statut;
        await afficherRubrique();
        informer(statut === 'VALIDE' ? 'Signalement validé.' : 'Signalement refusé.');
    });
}
async function afficherRubrique() {
    const lien = navigation.find(a => a.hash === location.hash) ?? navigation[0];
    const section = trouver(lien.hash);
    const tour = ++chargement;
    rubrique = section.id;
    informer('');
    trouver('#incident').hidden = true;
    for (const page of tous('main > section')) page.hidden = true;
    for (const a of navigation) a.removeAttribute('aria-current');
    lien.setAttribute('aria-current', 'page');
    trouver('#titre').textContent = lien.textContent;
    document.title = lien.textContent + ' · Administration PokéSafari';
    trouver('#aide-signaux').hidden = rubrique !== 'signalements';
    trouver('#titre').focus({ preventScroll: true });
    window.scrollTo(0, 0);
    const minuterie = setTimeout(() => { if (tour === chargement) informer('Chargement…'); }, 220);
    try {
        const route = rubrique === 'statistiques' ? 'statistiques.php'
            : rubrique === 'signalements' ? 'signalements.php?statut=' + trouver('#statut').value : 'contenus.php';
        const resultat = await api(route);
        if (tour !== chargement) return;
        if (resultat.lieux) donnees = resultat;
        if (rubrique === 'lieux') afficherLieu();
        if (rubrique === 'rencontres') afficherRencontres();
        if (rubrique === 'fiches') afficherFiches();
        if (rubrique === 'statistiques') montrerStatistiques(resultat);
        if (rubrique === 'signalements') montrerSignalements(resultat.signalements, traiterSignalement);
        section.hidden = false;
        informer('');
    } catch (probleme) {
        if (tour === chargement) {
            informer('');
            erreur(probleme);
        }
    } finally {
        clearTimeout(minuterie);
    }
}
trouver('#statut').addEventListener('change', afficherRubrique);
trouver('#recharger').addEventListener('click', afficherRubrique);
window.addEventListener('hashchange', () => {
    if (location.hash !== '#titre') afficherRubrique();
});
window.addEventListener('pageshow', evenement => {
    if (evenement.persisted) location.reload();
});
afficherRubrique();
