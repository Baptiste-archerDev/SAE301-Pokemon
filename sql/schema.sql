-- MySQL 8.4. Importer dans une base vide choisie par l'équipe.
-- Ce script ne supprime aucune table et ne crée aucun compte.
SET NAMES utf8mb4;
SET default_storage_engine = InnoDB;

CREATE TABLE compagnons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(80) NOT NULL,
    image VARCHAR(255) NOT NULL,
    image_shiny VARCHAR(255)
);

CREATE TABLE lieux (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    position_x DECIMAL(5,2) NOT NULL,
    position_y DECIMAL(5,2) NOT NULL,
    image_jour VARCHAR(255) NOT NULL,
    image_nuit VARCHAR(255),
    categorie ENUM('Ordinaire','Grotte') NOT NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    CHECK (position_x BETWEEN 0 AND 100 AND position_y BETWEEN 0 AND 100),
    CHECK (actif IN (0,1))
);

CREATE TABLE pokemons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numero_pokedex SMALLINT UNSIGNED NOT NULL,
    nom VARCHAR(100) NOT NULL,
    type_principal VARCHAR(24) NOT NULL,
    type_secondaire VARCHAR(24),
    description TEXT NOT NULL,
    image VARCHAR(255) NOT NULL,
    categorie ENUM('Ordinaire','Légendaire') NOT NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    CHECK (numero_pokedex > 0),
    CHECK (actif IN (0,1))
);

CREATE TABLE rencontres (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lieu_id INT UNSIGNED NOT NULL,
    pokemon_id INT UNSIGNED NOT NULL,
    mode ENUM('Noir','Blanc') NOT NULL,
    moment ENUM('Jour','Nuit','Indifférent') NOT NULL,
    condition_acces TINYINT UNSIGNED NOT NULL DEFAULT 0,
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    -- Plusieurs rencontres archivées peuvent occuper un ancien créneau.
    creneau_actif VARCHAR(12) GENERATED ALWAYS AS (IF(actif, moment, NULL)) STORED,
    CONSTRAINT uq_rencontre_pokemon UNIQUE (id, pokemon_id),
    CONSTRAINT uq_creneau UNIQUE (lieu_id, mode, creneau_actif),
    FOREIGN KEY (lieu_id) REFERENCES lieux(id),
    FOREIGN KEY (pokemon_id) REFERENCES pokemons(id),
    CHECK (actif IN (0,1)),
    CHECK ((moment = 'Indifférent' AND condition_acces = 8)
        OR (moment IN ('Jour','Nuit') AND condition_acces = 0))
);

CREATE TABLE anecdotes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    compagnon_id INT UNSIGNED NOT NULL,
    lieu_id INT UNSIGNED NOT NULL,
    texte TEXT NOT NULL,
    FOREIGN KEY (compagnon_id) REFERENCES compagnons(id),
    FOREIGN KEY (lieu_id) REFERENCES lieux(id)
);

CREATE TABLE visites (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empreinte_visite CHAR(64) NOT NULL,
    compagnon_id INT UNSIGNED,
    mode ENUM('Noir','Blanc') NOT NULL,
    moment ENUM('Jour','Nuit') NOT NULL DEFAULT 'Jour',
    commencee_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tirage_shiny_effectue BOOLEAN NOT NULL DEFAULT FALSE,
    compagnon_shiny_id INT UNSIGNED,
    CONSTRAINT uq_empreinte_visite UNIQUE (empreinte_visite),
    FOREIGN KEY (compagnon_id) REFERENCES compagnons(id),
    FOREIGN KEY (compagnon_shiny_id) REFERENCES compagnons(id),
    CHECK (tirage_shiny_effectue IN (0,1)),
    CHECK (tirage_shiny_effectue OR compagnon_shiny_id IS NULL)
);

CREATE TABLE decouvertes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visite_id INT UNSIGNED NOT NULL,
    rencontre_id INT UNSIGNED NOT NULL,
    pokemon_id INT UNSIGNED NOT NULL,
    decouverte_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_decouverte UNIQUE (visite_id, pokemon_id),
    FOREIGN KEY (visite_id) REFERENCES visites(id),
    -- La paire empêche de déclarer une espèce différente de celle de la rencontre.
    FOREIGN KEY (rencontre_id, pokemon_id) REFERENCES rencontres(id, pokemon_id)
);

CREATE TABLE observations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visite_id INT UNSIGNED NOT NULL,
    lieu_id INT UNSIGNED NOT NULL,
    texte VARCHAR(300) NOT NULL,
    creee_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (visite_id) REFERENCES visites(id),
    FOREIGN KEY (lieu_id) REFERENCES lieux(id),
    INDEX notes_du_lieu (visite_id, lieu_id, creee_le),
    CHECK (CHAR_LENGTH(TRIM(texte)) BETWEEN 1 AND 300)
);

CREATE TABLE administrateurs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL UNIQUE,
    mot_de_passe_hash VARCHAR(255) NOT NULL
);

CREATE TABLE signalements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visite_id INT UNSIGNED NOT NULL,
    lieu_id INT UNSIGNED NOT NULL,
    texte VARCHAR(300) NOT NULL,
    creee_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    administrateur_id INT UNSIGNED,
    statut ENUM('EN_ATTENTE','VALIDE','REFUSE') NOT NULL DEFAULT 'EN_ATTENTE',
    FOREIGN KEY (visite_id) REFERENCES visites(id),
    FOREIGN KEY (lieu_id) REFERENCES lieux(id),
    FOREIGN KEY (administrateur_id) REFERENCES administrateurs(id),
    INDEX signalements_a_traiter (statut, creee_le),
    CHECK (CHAR_LENGTH(TRIM(texte)) BETWEEN 1 AND 300),
    CHECK ((statut = 'EN_ATTENTE' AND administrateur_id IS NULL)
        OR (statut IN ('VALIDE','REFUSE') AND administrateur_id IS NOT NULL))
);
