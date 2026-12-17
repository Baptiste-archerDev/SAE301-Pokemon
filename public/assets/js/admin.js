// Les données viennent de la page PHP. On garde le brouillon dans le navigateur.
const catalogue = JSON.parse(document.querySelector('#catalogue').textContent);
const gestion = document.querySelector('#gestion');
gestion.innerHTML = `
    <p>Les modifications restent dans cet aperçu. Changer de fiche efface le brouillon.</p>
    <div class="choix">
        <label>Contenu<select id="groupe">
            <option value="lieux">Lieux</option><option value="fiches">Pokémon</option>
        </select></label>
        <label>Élément<select id="element"></select></label>
    </div>
    <div class="colonnes">
        <form id="brouillon"></form>
        <section aria-label="Aperçu du brouillon">
            <strong>Aperçu</strong><h2></h2><p id="details"></p><p id="description"></p>
            <div id="images"></div>
        </section>
    </div>`;

const groupe = gestion.querySelector('#groupe');
const element = gestion.querySelector('#element');
const formulaire = gestion.querySelector('#brouillon');
const images = gestion.querySelector('#images');

// On affiche les noms avec textContent ou Option pour les garder en texte.
function lister() {
    element.replaceChildren();
    catalogue[groupe.value].forEach((ligne, index) => {
        element.add(new Option(ligne.nom, index));
    });
    element.add(new Option('Créer un brouillon', ''));
    element.selectedIndex = 0;
    afficher();
}

// Une image de jour et une de nuit pour un lieu, une seule pour une fiche.
function ajouterImage(champ, titre, ligne) {
    const bloc = document.createElement('fieldset');
    bloc.innerHTML = `<legend>${titre}</legend>
        <label>Image existante<select></select></label>
        <label>Ou fichier WebP local<input type="file" accept="image/webp"></label>
        <small role="status"></small>`;
    formulaire.append(bloc);
    const choix = bloc.querySelector('select');
    const fichier = bloc.querySelector('input');
    const message = bloc.querySelector('small');
    choix.add(new Option('Aucune', ''));

    // Plusieurs lignes peuvent utiliser le même fichier.
    const chemins = new Set(catalogue[groupe.value].map(item => item[champ]));
    for (const chemin of chemins) {
        if (typeof chemin === 'string' && chemin.startsWith('/assets/images/')) {
            choix.add(new Option(chemin.split('/').pop(), chemin));
        }
    }
    choix.value = ligne[champ] || '';
    const image = document.createElement('img');
    image.alt = titre;
    images.append(image);
    image.onerror = () => {
        image.hidden = true;
        message.textContent = 'Image indisponible.';
    };

    function montrer(source) {
        message.textContent = '';
        image.hidden = !source;
        if (source) image.src = source;
        else image.removeAttribute('src');
    }

    choix.onchange = () => {
        fichier.value = '';
        montrer(choix.value);
    };
    fichier.onchange = () => {
        const photo = fichier.files[0];
        montrer(choix.value);
        if (!photo) return;
        if (photo.type !== 'image/webp') {
            fichier.value = '';
            message.textContent = 'Choisis une image WebP.';
            return;
        }
        // FileReader lit le fichier sur cet ordinateur sans l’envoyer au serveur.
        const lecteur = new FileReader();
        lecteur.onload = () => {
            if (fichier.files[0] === photo) montrer(lecteur.result);
        };
        lecteur.readAsDataURL(photo);
    };
    montrer(choix.value);
}

function afficher() {
    const lieu = groupe.value === 'lieux';
    const ligne = catalogue[groupe.value][element.value] || {};
    const categorie = lieu ? 'Grotte' : 'Légendaire';
    images.replaceChildren();
    formulaire.innerHTML = `
        <label>Nom<input name="nom" maxlength="100" required></label>
        <label>Catégorie<select name="categorie">
            <option>Ordinaire</option><option>${categorie}</option>
        </select></label>
        <label>Description<textarea name="description" rows="4" required></textarea></label>
        <label><input type="checkbox" name="actif"> Actif</label>`;
    if (lieu) {
        formulaire.insertAdjacentHTML('beforeend', `
            <label>Position X (%)<input type="number" name="position_x" min="0" max="100" step="0.01" required></label>
            <label>Position Y (%)<input type="number" name="position_y" min="0" max="100" step="0.01" required></label>`);
    } else {
        formulaire.insertAdjacentHTML('beforeend', `
            <label>Numéro Pokédex<input type="number" name="numero_pokedex" min="1" max="65535" required></label>
            <label>Type principal<input name="type_principal" maxlength="24" required></label>
            <label>Type secondaire<input name="type_secondaire" maxlength="24"></label>`);
    }

    // On remplit chaque champ avec la colonne du même nom.
    for (const champ of formulaire.elements) {
        if (champ.type === 'checkbox') champ.checked = Number(ligne.actif ?? 1) === 1;
        else champ.value = ligne[champ.name] ?? champ.value;
    }
    if (lieu) {
        ajouterImage('image_jour', 'Jour', ligne);
        ajouterImage('image_nuit', 'Nuit', ligne);
    } else {
        ajouterImage('image', 'Portrait', ligne);
    }
    apercu();
}

function apercu() {
    const champs = Object.fromEntries(new FormData(formulaire));
    const details = groupe.value === 'lieux'
        ? ['X ' + (champs.position_x || '–') + ' %', 'Y ' + (champs.position_y || '–') + ' %']
        : [champs.numero_pokedex, champs.type_principal, champs.type_secondaire];
    gestion.querySelector('h2').textContent = champs.nom || 'Sans nom';
    gestion.querySelector('#description').textContent = champs.description;
    gestion.querySelector('#details').textContent =
        [champs.categorie, ...details, champs.actif ? 'Actif' : 'Inactif'].filter(Boolean).join(' · ');
}

formulaire.onsubmit = evenement => evenement.preventDefault();
formulaire.oninput = apercu;
groupe.onchange = lister;
element.onchange = afficher;
lister();