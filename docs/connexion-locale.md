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
