<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/demarrage.php';
SessionAdmin::ouvrir();
try {
    SessionAdmin::exigerCompte();
} catch (ErreurSite $e) {
    header('Location: /admin/connexion.php');
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Administration temporairement indisponible.');
}
$jeton = $_SESSION['csrf'];
session_write_close();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="jeton" content="<?= $jeton ?>">
    <title>Administration · PokéSafari</title>
    <link rel="stylesheet" href="/assets/css/gestion.css">
    <script type="module" src="/assets/js/admin.js"></script>
</head>
<body class="administration">
<a href="#titre" class="evitement">Aller au contenu</a>
<aside>
    <header>
        <strong>PokéSafari</strong>
        <p>Administration</p>
    </header>
    <nav aria-label="Administration">
        <a href="#lieux">Lieux</a>
        <a href="#rencontres">Rencontres et anecdotes</a>
        <a href="#fiches">Fiches Pokémon</a>
        <a href="#statistiques">Visites et statistiques</a>
        <a href="#signalements">Signalements</a>
    </nav>
    <form action="/admin/deconnexion.php" method="post">
        <input type="hidden" name="csrf" value="<?= $jeton ?>">
        <button class="lien">Se déconnecter</button>
    </form>
</aside>
<main>
    <header class="entete">
        <h1 id="titre" tabindex="-1">Lieux</h1>
        <p id="aide-signaux" hidden>Messages envoyés à l’équipe par les visiteurs.</p>
    </header>
    <p id="suivi" role="status"></p>
    <div id="incident" role="alert" hidden>
        <p class="erreur"></p>
        <button class="secondaire" id="recharger">Recharger</button>
    </div>
    <noscript>Active JavaScript pour consulter les contenus.</noscript>
    <section id="lieux" aria-label="Gestion des lieux" hidden>
        <div class="ligne choix-lieu">
            <select id="liste-lieux" aria-label="Lieu à modifier"></select>
            <button type="button" class="principal" id="nouveau-lieu">Nouveau lieu +</button>
        </div>
        <form id="formulaire-lieu">
            <div class="deux">
                <label>Nom<input name="nom" required maxlength="100"></label>
                <fieldset>
                    <legend>Position sur la carte</legend>
                    <div class="position">
                        <label>X <input type="number" name="position_x" required min="0" max="100" step="0.01"> %</label>
                        <label>Y <input type="number" name="position_y" required min="0" max="100" step="0.01"> %</label>
                    </div>
                </fieldset>
            </div>
            <label id="categorie-lieu" hidden>Catégorie
                <select name="categorie"><option>Ordinaire</option><option>Grotte</option></select>
            </label>
            <label>Description<textarea name="description" rows="1" required></textarea></label>
            <fieldset class="illustrations">
                <legend>Illustrations du lieu</legend>
                <div>
                    <button class="visuel" type="button" data-image="image_jour">
                        <img alt="" hidden><span>Jour</span>
                    </button>
                    <button class="visuel" type="button" data-image="image_nuit">
                        <img alt="" hidden><span>Nuit</span>
                    </button>
                </div>
                <input type="hidden" name="image_jour">
                <input type="hidden" name="image_nuit">
            </fieldset>
            <a id="associees" href="#rencontres">Rencontres et anecdotes associées →</a>
            <div class="ligne validation">
                <button class="principal" id="sauver-lieu">Enregistrer les modifications</button>
                <button type="button" class="principal" id="publier-lieu" hidden>Remplacer un lieu</button>
                <button type="button" class="danger" id="supprimer-lieu">Supprimer le lieu</button>
                <button type="button" class="secondaire" id="annuler-lieu" hidden>Annuler</button>
            </div>
        </form>
    </section>
    <section id="rencontres" aria-label="Affectations et anecdotes" hidden>
        <form id="formulaire-rencontres">
            <div class="deux">
                <label>Lieu<select name="lieu_id"></select></label>
                <label>Mode<select name="mode"><option>Noir</option><option>Blanc</option></select></label>
            </div>
            <div id="choix-rencontres" class="deux">
                <label>Rencontre de jour<select name="jour"></select></label>
                <label>Rencontre de nuit<select name="nuit"></select></label>
            </div>
            <label id="choix-legendaire" hidden>Rencontre de jour et de nuit<select name="legendaire"></select></label>
            <p id="hors-ligne" hidden>Les rencontres seront reprises du lieu remplacé lors de la publication.</p>
            <div class="anecdote">
                <h2>Anecdote du compagnon</h2>
                <div class="deux">
                    <label>Compagnon<select name="compagnon_id"></select></label>
                    <label>Texte<textarea name="texte" rows="1"></textarea></label>
                </div>
            </div>
            <div class="ligne validation">
                <button class="principal">Enregistrer</button>
                <button type="button" class="lien" id="retirer-anecdote">Supprimer l’anecdote</button>
            </div>
        </form>
    </section>
    <section id="fiches" aria-label="Liste des fiches" hidden>
        <button type="button" class="principal" id="nouvelle-fiche">Ajouter une fiche +</button>
        <ul id="liste-fiches" class="cartes"></ul>
    </section>
    <section id="statistiques" aria-label="Statistiques des visites" hidden>
        <h2>Visites par mode</h2>
        <div class="mesure">
            <label for="barre-noir">Noir <span id="nombre-noir"></span></label>
            <meter min="0" max="1" value="0" id="barre-noir"></meter>
        </div>
        <div class="mesure">
            <label for="barre-blanc">Blanc <span id="nombre-blanc"></span></label>
            <meter min="0" max="1" value="0" id="barre-blanc"></meter>
        </div>
        <div class="frequence">
            <h3>Découverte la plus fréquente</h3>
            <p id="plus-frequente"></p>
        </div>
        <details id="frequences">
            <summary>Toutes les découvertes</summary>
            <ol></ol>
        </details>
        <details id="visites">
            <summary>Visites enregistrées</summary>
            <p hidden>Aucune visite enregistrée.</p>
            <table>
                <thead><tr><th>Date</th><th>Mode</th><th>Progression</th><th>Lieux découverts</th></tr></thead>
                <tbody></tbody>
            </table>
        </details>
    </section>
    <section id="signalements" aria-label="Traitement des signalements" hidden>
        <select id="statut" aria-label="Afficher les signalements par statut">
            <option value="EN_ATTENTE">En attente</option>
            <option value="VALIDE">Validés</option>
            <option value="REFUSE">Refusés</option>
        </select>
        <p id="aucun-signalement" hidden></p>
        <ul id="liste-signalements" class="cartes"></ul>
    </section>
</main>

<dialog id="fiche" aria-labelledby="titre-fiche">
    <form id="formulaire-fiche">
        <h2 id="titre-fiche">Ajouter une fiche</h2>
        <fieldset id="champs-fiche">
            <div class="deux">
                <label>Nom<input name="nom" required maxlength="100"></label>
                <label>Numéro du Pokédex<input type="number" name="numero_pokedex" min="1" max="65535" required></label>
            </div>
            <div class="deux">
                <label>Type principal<input name="type_principal" required maxlength="24" list="types"></label>
                <label>Type secondaire<input name="type_secondaire" maxlength="24" list="types"></label>
            </div>
            <datalist id="types"></datalist>
            <label>Description<textarea name="description" rows="3" required></textarea></label>
            <div class="deux">
                <label>Catégorie
                    <select name="categorie"><option>Ordinaire</option><option>Légendaire</option></select>
                </label>
                <button class="visuel" type="button" data-image="image"><img alt="" hidden><span>Illustration</span></button>
                <input type="hidden" name="image">
            </div>
        </fieldset>
        <p class="erreur" role="alert"></p>
        <div class="ligne">
            <button type="button" data-fermer class="secondaire">Fermer</button>
            <button type="submit" class="principal" id="sauver-fiche">Enregistrer</button>
        </div>
    </form>
</dialog>
<dialog id="mediatheque" aria-labelledby="titre-images">
    <div class="ligne">
        <h2 id="titre-images">Choisir une illustration</h2>
        <button type="button" class="secondaire" data-fermer>Fermer</button>
    </div>
    <div id="images"></div>
    <p class="erreur" role="alert"></p>
    <label>Importer une image WebP fixe de 2 Mo maximum
        <input type="file" id="importer" accept=".webp,image/webp">
    </label>
    <button class="secondaire" id="sans-nuit">Assombrir le décor de jour</button>
</dialog>

<dialog id="confirmation" aria-labelledby="titre-confirmation">
    <form id="formulaire-confirmation">
        <h2 id="titre-confirmation"></h2>
        <p id="avertissement"></p>
        <label id="remplacer">Remplacement<select name="cible"></select></label>
        <p class="erreur" role="alert"></p>
        <div class="ligne">
            <button type="button" class="secondaire" data-fermer>Annuler</button>
            <button type="submit" class="danger" id="confirmer">Confirmer</button>
        </div>
    </form>
</dialog>

<template id="modele-fiche">
    <li class="carte-fiche">
        <img alt="" loading="lazy" width="92" height="92">
        <div><h2></h2><p></p></div>
        <div class="boutons">
            <button class="secondaire" data-action="consulter">Consulter</button>
            <button class="secondaire" data-action="modifier">Modifier</button>
            <button class="danger" data-action="supprimer">Supprimer</button>
        </div>
    </li>
</template>
<template id="modele-image">
    <button type="button" class="visuel"><img alt="" loading="lazy"><span></span></button>
</template>
<template id="modele-visite">
    <tr><td></td><td></td><td></td><td></td></tr>
</template>
<template id="modele-signalement">
    <li class="signalement">
        <div class="ligne"><h2></h2><strong></strong></div>
        <h3>Message du visiteur</h3>
        <p class="texte"></p>
        <div class="ligne">
            <p class="consigne">Valide le signalement une fois la correction effectuée sur le site.</p>
            <time></time>
        </div>
        <div class="boutons">
            <button class="danger" data-statut="REFUSE">Refuser</button>
            <button class="principal" data-statut="VALIDE">Valider</button>
        </div>
    </li>
</template>
</body>
</html>
