<?php
// Fichiers de config
require_once "vendor/autoload.php";
require_once "config/config.class.php";
date_default_timezone_set(Config::get('localization')['timezone']);

// Cookie de session illisible en JavaScript (HttpOnly), non envoyé par les formulaires d'autres sites (SameSite)
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);

// Refuser un identifiant de session inventé par un attaquant
ini_set('session.use_strict_mode', '1');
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
require_once "modeles/categorie.dao.php";
require_once "modeles/media.class.php";
require_once "modeles/probleme.class.php";
require_once "modeles/probleme.dao.php";
require_once "modeles/utilisateur.class.php";
require_once "modeles/utilisateur.dao.php";