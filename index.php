<?php
require_once "include.php";

try {
    if (isset($_GET['controleur'])) {
        $controleurName = $_GET['controleur'];
    } else {
        $controleurName = "";
    }

    if (isset($_GET['methode'])) {
        $methode = $_GET['methode'];
    } else {
        $methode = "";
    }

    if ($controleurName == "" && $methode == "") {
        $controleurName = "probleme";
        $methode = "lister";
    }

    if ($controleurName == "") {
        throw new Exception("Le controleur n'est pas défini");
    }

    if ($methode == "") {
        throw new Exception("La méthode n'est pas définie");
    }

    $controleur = ControllerFactory::getController($controleurName, $loader, $twig);
    $controleur->call($methode);
} catch (PDOException $e) {
    error_log($e);
    die("Erreur : problème d'accès aux données.");
} catch (Exception $e) {
    die('Erreur : ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
} catch (Error $e) {
    error_log($e);
    die('Erreur : requête invalide.');
}