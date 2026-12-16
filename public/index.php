<?php

// Active la vérification stricte des types
declare(strict_types=1);

// Page visiteur de PokéSafari. Les données du Pokédex arriveront par l'API à l'étape B2.
$titrePage = 'PokéSafari';

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titrePage, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="PokéSafari, visite virtuelle en 2D inspirée de Pokémon Noir et Blanc : explorez les lieux d'Unys et complétez votre Pokédex.">
    <link rel="preload" href="assets/fonts/press-start-2p-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="assets/css/fenetres.css">
    <script type="module" src="assets/js/pokedex.js"></script>
    <link rel="stylesheet" href="assets/css/scene.css">
    <script type="module" src="assets/js/scene.js"></script>
</head>
<body>
    <main id="exploration">
        <h1 class="lecteur"><?= htmlspecialchars($titrePage, ENT_QUOTES, 'UTF-8') ?></h1>

        <p id="etat-scene" role="status"></p>
        <section id="scene" class="scene" hidden aria-labelledby="nom-lieu">
            <div class="paysage">
                <img id="decor" alt="">
                <button type="button" id="rencontre" class="rencontre"></button>
                <button type="button" id="retour-carte">← Carte</button>
            </div>
            <div class="informations">
                <h2 id="nom-lieu"></h2>
                <button type="button" id="deplier" aria-controls="description" aria-expanded="false">Voir la description</button>
                <p id="description" hidden></p>
                <div id="guide-scene" hidden>
                    <img id="portrait-guide" alt="" hidden>
                    <div>
                        <strong id="nom-guide"></strong>
                        <p id="replique" aria-live="polite"></p>
                        <button type="button" id="dialogue" aria-controls="replique" hidden></button>
                    </div>
                </div>
            </div>
        </section>

        <button class="ouvrir-pokedex" id="ouvrir-pokedex" aria-controls="pokedex" aria-expanded="false">
            <span class="lecteur">Ouvrir le Pokédex</span>
        </button>

        <aside class="pokedex" id="pokedex" aria-labelledby="titre-pokedex" hidden>
            <header>
                <h2 id="titre-pokedex" data-majuscules>Pokédex</h2>
                <output id="compteur"></output>
            </header>
            <div class="feuillet">
                <form role="search" id="recherche">
                    <label class="barre papier">
                        <span class="lecteur">Nom ou numéro du Pokémon</span>
                        <input type="search" name="q" placeholder="Rechercher…" maxlength="100" autocomplete="off">
                    </label>
                    <div class="filtres">
                        <button class="papier type" type="button" aria-expanded="false" aria-controls="liste-types" id="filtrer">Tous les types</button>
                        <div class="papier" id="liste-types" role="group" aria-label="Filtre par type" hidden></div>
                    </div>
                </form>
                <p id="resultats" role="status" hidden></p>
                <ul id="collection"></ul>
            </div>
            <footer>
                <div id="pagination" hidden>
                    <button class="papier" id="avant" aria-label="Page précédente"><span aria-hidden="true">‹</span></button>
                    <span id="numero-page"></span>
                    <button class="papier" id="apres" aria-label="Page suivante"><span aria-hidden="true">›</span></button>
                </div>
                <button class="papier replier" id="replier">Replier</button>
            </footer>
        </aside>

        <dialog id="fiche" aria-labelledby="nom-pokemon">
            <button class="papier retour-lieu" id="fermer-fiche">Revenir au lieu</button>
            <img alt="" class="portrait sprite" width="320" height="320">
            <div class="details-fiche"></div>
        </dialog>
    </main>

    <template id="modele-fiche">
        <article class="papier">
            <img alt="" class="miniature sprite" width="182" height="182">
            <div class="identite">
                <p class="etiquette"></p>
                <h2 id="nom-pokemon"></h2>
                <p class="texte-fiche"></p>
            </div>
            <div class="ajout">
                <button class="papier ajouter">Ajouter au Pokédex</button>
                <p class="erreur" role="alert"></p>
            </div>
        </article>
    </template>
    <template id="modele-case">
        <li><button type="button"><img class="sprite" loading="lazy" alt="" width="99" height="99"><span></span></button></li>
    </template>
    <template id="modele-inconnu">
        <li class="inconnu"><span aria-hidden="true">?</span>Pas encore<br>rencontré</li>
    </template>
</body>
</html>
