<?php
// Fichiers de config
require_once "vendor/autoload.php";
require_once "config/config.class.php";
date_default_timezone_set(Config::get('localization')['timezone']);

// Démarrer la session
session_start();

require_once "config/twig.php";

// Contrôleurs
require_once "controllers/validator.class.php";
require_once "controllers/controller.class.php";
require_once "controllers/controller_factory.class.php";
require_once "controllers/controller_probleme.class.php";
require_once "controllers/controller_utilisateur.class.php";

// Modèles
require_once "modeles/bd.class.php";
require_once "modeles/coordonnees.class.php";
require_once "modeles/adresse.class.php";
require_once "modeles/categorie.class.php";
require_once "modeles/media.class.php";
require_once "modeles/probleme.class.php";
require_once "modeles/probleme.dao.php";
require_once "modeles/utilisateur.class.php";
require_once "modeles/utilisateur.dao.php";

// Démarrer la session
session_start();