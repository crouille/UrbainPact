-- =====================================================================
-- UrbainPact : création des tables (MySQL 8, InnoDB, utf8mb4)
-- Traduction du diagramme de classes (C4_base-de-donnees/diagramme_de_classe.jpg).
-- À exécuter dans la base de l'application (ex. : urbainpact en local).
-- Le préfixe "up_" doit correspondre à database.prefixe dans config/config.json.
-- Le script supprime puis recrée les tables : les données existantes sont perdues.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS up_voter;
DROP TABLE IF EXISTS up_signaler;
DROP TABLE IF EXISTS up_rattacher;
DROP TABLE IF EXISTS up_attribuer;
DROP TABLE IF EXISTS up_media;
DROP TABLE IF EXISTS up_probleme;
DROP TABLE IF EXISTS up_categorie;
DROP TABLE IF EXISTS up_equipe;
DROP TABLE IF EXISTS up_utilisateur;
DROP TABLE IF EXISTS up_coordonnees;
DROP TABLE IF EXISTS up_adresse;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Adresse
-- codePostal : CHAR(5) au lieu du SMALLINT du diagramme (69006 dépasse
-- la capacité d'un SMALLINT, et un code comme 01000 perdrait son zéro).
-- ---------------------------------------------------------------------
CREATE TABLE up_adresse (
    idAdresse         INT AUTO_INCREMENT PRIMARY KEY,
    numeroRue         INT          NULL,
    libelleRue        VARCHAR(100) NOT NULL,
    complementAdresse VARCHAR(100) NULL,
    codePostal        CHAR(5)      NOT NULL,
    ville             VARCHAR(100) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- Coordonnées GPS : appartenir (* -> 0..1 adresse)
-- ---------------------------------------------------------------------
CREATE TABLE up_coordonnees (
    idCoordonnees INT AUTO_INCREMENT PRIMARY KEY,
    latitude      DOUBLE NOT NULL,
    longitude     DOUBLE NOT NULL,
    idAdresse     INT    NULL,
    CONSTRAINT fk_coordonnees_adresse FOREIGN KEY (idAdresse)
        REFERENCES up_adresse (idAdresse) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- Utilisateur : habiter (* -> 1 adresse)
-- email unique (sert d'identifiant de connexion) ; mdp contient le hash
-- produit par password_hash().
-- ---------------------------------------------------------------------
CREATE TABLE up_utilisateur (
    idUtilisateur INT AUTO_INCREMENT PRIMARY KEY,
    role          VARCHAR(50)  NOT NULL DEFAULT 'citoyen',
    prenom        VARCHAR(100) NOT NULL,
    nom           VARCHAR(100) NOT NULL,
    dateNaissance DATE         NOT NULL,
    email         VARCHAR(100) NOT NULL,
    mdp           VARCHAR(256) NOT NULL,
    idAdresse     INT          NOT NULL,
    CONSTRAINT uq_utilisateur_email UNIQUE (email),
    CONSTRAINT fk_utilisateur_adresse FOREIGN KEY (idAdresse)
        REFERENCES up_adresse (idAdresse)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- Équipe et attribuer (N-N utilisateur <-> équipe)
-- ---------------------------------------------------------------------
CREATE TABLE up_equipe (
    idEquipe INT AUTO_INCREMENT PRIMARY KEY,
    nom      VARCHAR(50) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE up_attribuer (
    idUtilisateur INT NOT NULL,
    idEquipe      INT NOT NULL,
    PRIMARY KEY (idUtilisateur, idEquipe),
    CONSTRAINT fk_attribuer_utilisateur FOREIGN KEY (idUtilisateur)
        REFERENCES up_utilisateur (idUtilisateur) ON DELETE CASCADE,
    CONSTRAINT fk_attribuer_equipe FOREIGN KEY (idEquipe)
        REFERENCES up_equipe (idEquipe) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- Catégorie
-- ---------------------------------------------------------------------
CREATE TABLE up_categorie (
    idCategorie INT AUTO_INCREMENT PRIMARY KEY,
    libelle     VARCHAR(50) NOT NULL,
    CONSTRAINT uq_categorie_libelle UNIQUE (libelle)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- Problème : type 1 = signalement, 0 = idée.
-- localiser : idCoordonnees est nullable, car une idée n'a pas forcément
-- de localisation (note du diagramme).
-- declarer (0..1 utilisateur) et assigner (0..1 équipe) : nullables.
-- ---------------------------------------------------------------------
CREATE TABLE up_probleme (
    idProbleme    INT AUTO_INCREMENT PRIMARY KEY,
    type          BOOLEAN       NOT NULL,
    titre         VARCHAR(100)  NOT NULL,
    dateHeure     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    etat          VARCHAR(15)   NOT NULL,
    description   VARCHAR(1000) NOT NULL,
    idCoordonnees INT           NULL,
    idUtilisateur INT           NULL,
    idEquipe      INT           NULL,
    CONSTRAINT fk_probleme_coordonnees FOREIGN KEY (idCoordonnees)
        REFERENCES up_coordonnees (idCoordonnees),
    CONSTRAINT fk_probleme_utilisateur FOREIGN KEY (idUtilisateur)
        REFERENCES up_utilisateur (idUtilisateur) ON DELETE SET NULL,
    CONSTRAINT fk_probleme_equipe FOREIGN KEY (idEquipe)
        REFERENCES up_equipe (idEquipe) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- Média : capturer (0..1 média par problème) ; type 1 = photo, 0 = vidéo.
-- ---------------------------------------------------------------------
CREATE TABLE up_media (
    idMedia    INT AUTO_INCREMENT PRIMARY KEY,
    type       BOOLEAN      NOT NULL,
    url        VARCHAR(100) NOT NULL,
    idProbleme INT          NOT NULL,
    CONSTRAINT uq_media_probleme UNIQUE (idProbleme),
    CONSTRAINT fk_media_probleme FOREIGN KEY (idProbleme)
        REFERENCES up_probleme (idProbleme) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- rattacher (N-N problème <-> catégorie)
-- ---------------------------------------------------------------------
CREATE TABLE up_rattacher (
    idProbleme  INT NOT NULL,
    idCategorie INT NOT NULL,
    PRIMARY KEY (idProbleme, idCategorie),
    CONSTRAINT fk_rattacher_probleme FOREIGN KEY (idProbleme)
        REFERENCES up_probleme (idProbleme) ON DELETE CASCADE,
    CONSTRAINT fk_rattacher_categorie FOREIGN KEY (idCategorie)
        REFERENCES up_categorie (idCategorie)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- signaler (N-N problème <-> utilisateur, avec attributs)
-- ---------------------------------------------------------------------
CREATE TABLE up_signaler (
    idProbleme    INT           NOT NULL,
    idUtilisateur INT           NOT NULL,
    dateHeure     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    raison        VARCHAR(1000) NOT NULL,
    PRIMARY KEY (idProbleme, idUtilisateur),
    CONSTRAINT fk_signaler_probleme FOREIGN KEY (idProbleme)
        REFERENCES up_probleme (idProbleme) ON DELETE CASCADE,
    CONSTRAINT fk_signaler_utilisateur FOREIGN KEY (idUtilisateur)
        REFERENCES up_utilisateur (idUtilisateur) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- voter (N-N problème <-> utilisateur, avec attributs) ; type 1 = pour, 0 = contre.
-- ---------------------------------------------------------------------
CREATE TABLE up_voter (
    idProbleme    INT      NOT NULL,
    idUtilisateur INT      NOT NULL,
    dateHeure     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    type          BOOLEAN  NOT NULL,
    PRIMARY KEY (idProbleme, idUtilisateur),
    CONSTRAINT fk_voter_probleme FOREIGN KEY (idProbleme)
        REFERENCES up_probleme (idProbleme) ON DELETE CASCADE,
    CONSTRAINT fk_voter_utilisateur FOREIGN KEY (idUtilisateur)
        REFERENCES up_utilisateur (idUtilisateur) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- Données de référence
-- ---------------------------------------------------------------------
INSERT INTO up_categorie (idCategorie, libelle) VALUES
(1, 'Voirie'),
(2, 'Éclairage public'),
(3, 'Propreté'),
(4, 'Espaces verts'),
(5, 'Mobilier urbain'),
(6, 'Signalisation');
