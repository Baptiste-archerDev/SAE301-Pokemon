# Tester la connexion à PokéSafari

Utiliser PHP 8.4 avec les extensions `pdo_mysql` et `mbstring`. Pour les tests, choisir une base MySQL vide réservée au projet. Importer d'abord `sql/schema.sql`, puis `sql/donnees-test.sql` une seule fois.

## Configuration sur son ordinateur

Copier `.env.example` dans `.env` à la racine du dépôt et renseigner les paramètres de sa base. Si un mot de passe contient des caractères spéciaux, on peut utiliser la configuration PHP en copiant `config/exemple.php` dans `config/local.php`.

La connexion lit en priorité le fichier désigné par la variable `SAFARI_CONFIG`, puis `config/local.php`, puis `.env`. Garder les identifiants sur son ordinateur. Seul le dossier `public/` doit être accessible depuis le navigateur.

## Vérifications depuis la racine du dépôt

- `php tests/testSaisie.php` vérifie les identifiants et les deux versions sans contacter MySQL.
- `php tests/testConnexion.php` lit la forêt, cherche un lieu absent et vérifie le partage de la connexion entre les dépôts. Le test utilise les cinq lieux du jeu de données initial.
- Pour simuler une panne, utiliser une configuration de test avec un port local inutilisé et lancer `php tests/testConnexion.php --panne`. Le message doit rester général. Ne pas arrêter un serveur partagé.

## Contrôle du serveur avant les tests

Depuis la racine du dépôt, lance `php scripts/verifier-serveur.php`. Le script vérifie PHP 8.4 ou plus récent, pdo_mysql, mbstring et la présence des dix tables. Il ne modifie aucune donnée. Le code de sortie vaut 1 si un contrôle obligatoire échoue.

Un avertissement sur GD indique que l’import WebP de K3 reste à vérifier. Le contrôle porte sur le PHP du terminal. Il faudra aussi vérifier la configuration du serveur web et HTTPS en préproduction.

Lance `php tests/testServeur.php` pour simuler les tables manquantes sans connexion à MySQL.

## Vérifier les accès en local

À la racine du projet, lance `php -S 127.0.0.1:8032 -t public` puis, dans un autre terminal, `php tests/testAcces.php`. Arrête le serveur avec Ctrl+C après le test.

Le test utilise uniquement le serveur local et la base de test. Il vérifie les chemins privés, les demandes sans visite et l’accès à l’administration sans session. Pour une adresse inconnue, le serveur PHP local peut renvoyer la page d’accueil. Le test compare alors son contenu à celui de `public/index.html`.

Pour valider A3a, lance `php tests/testAcces.php --complet` avec l’extension PHP DOM. Ce mode échoue si les pages ou la session manquent. Il vérifie la redirection, les champs du formulaire et le refus des envois sans jeton. Sans cette option, le test signale les fichiers manquants et permet de vérifier les autres accès. Ces essais locaux ne valident pas encore la configuration HTTPS de l’hébergement.

## Exemple pour la carte

Voici un élément du tableau `lieux` prévu pour la carte, après le choix du compagnon et avant la première découverte. Les coordonnées sont des pourcentages. Le champ `trouves` compte les Pokémon déjà découverts dans ce lieu.

```json
{
    "id": 1,
    "nom": "Forêt d’Empoigne",
    "x": 75.83,
    "y": 65.16,
    "grotte": false,
    "verrouille": false,
    "trouves": 0
}
```

## Lancer tous les tests PHP en local

Prépare une base MySQL locale réservée aux essais, par exemple `pokesafari_test`. Importe une seule fois `sql/schema.sql` puis `sql/donnees-test.sql` dans cette base vide. Utilise un compte qui a seulement accès à cette base.

Copie `config/exemple.php` hors du dépôt, par exemple dans `../recette.php`, puis renseigne les paramètres de cette base. Utilise PHP 8.4 avec PDO MySQL, mbstring et DOM. Libère le port 8032 avant de lancer cette commande depuis la racine du dépôt.

```sh
php scripts/recette-locale.php ../recette.php
```

Le script accepte une base locale dont le nom finit par `_test`. Il vérifie la base ouverte, démarre un serveur sur `127.0.0.1:8032` avec `public/` comme racine, puis exécute les tests PHP, y compris le contrôle complet de l’administration. Il arrête son serveur à la fin. Un code de sortie différent de zéro indique un problème.

Les tests créent des données temporaires. Ne les lance pas sur la base des visiteurs. La vérification HTTPS de l’hébergement reste à faire séparément.
