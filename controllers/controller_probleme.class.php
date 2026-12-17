<?php

use TWIG\Loader\FilesystemLoader;
use TWIG\Environment;

class ControllerProbleme extends Controller
{
    public function __construct(FilesystemLoader $l, Environment $t)
    {
        return parent::__construct($l, $t);
    }

    public function afficher(): void
    {
        $dao = new ProblemeDAO($this->getPdo());
        $problemes = $dao->findAllWithDetail();

        $template = $this->getTwig()->load('problemes.html.twig');
        echo $template->render(['problemes' => $problemes]);
    }

    public function listerSansDetails()
    {
        $manager = new ProblemeDAO($this->getPdo());
        $problemes = $manager->findAll();

        $template = $this->getTwig()->load('problemes.html.twig');
        echo $template->render(array(
            'problemes' => $problemes
        ));
    }

    public function lister()
    {
        $manager = new ProblemeDAO($this->getPdo());
        $problemes = $manager->findAllWithDetail();

        $template = $this->getTwig()->load('problemes.html.twig');
        echo $template->render(array(
            'problemes' => $problemes
        ));
    }
    
    /**
     * @brief Affiche la page d'accueil du site.
     *
     * @details Récupère les problèmes depuis la base de données, calcule le nombre
     * de signalements, de problèmes résolus et d'idées, puis affiche le template
     * Twig 'accueil.html.twig'.
     *
     * @throws \Exception Si une erreur survient lors du chargement du template Twig.
     */
    public function accueil()
    {
        $manager = new ProblemeDAO($this->getPdo());
        $problemes = $manager->findAllWithDetail();
        
        // les 3 variables envoyés a la page d'accueil
        $nbSignalements = 0;
        $nbResolus = 0;
        $nbIdees = 0;
        
        foreach ($problemes as $probleme) {
            if ($probleme->getType()) {
                $nbSignalements++;
            } else {
                $nbIdees++;
            }

            if ($probleme->getEtat() == 'résolu') {
                $nbResolus++;
            }
        }

        $template = $this->getTwig()->load('accueil.html.twig');
        echo $template->render(array(
            'problemes' => $problemes,
            'nbSignalements' => $nbSignalements,
            'nbResolus' => $nbResolus,
            'nbIdees' => $nbIdees,
            'menu' => 'accueil'
        ));
    } 

    public function backoffice(): void
    {
        if (!isset($_SESSION['utilisateur'])) {
            header('Location: index.php?controleur=utilisateur&methode=afficherConnexion');
            exit;
        }

        if (!isset($_SESSION['utilisateur']['role']) || ($_SESSION['utilisateur']['role'] !== 'admin' && $_SESSION['utilisateur']['role'] !== 'agent')) {
            header('Location: index.php');
            exit;
        }

        $manager = new ProblemeDAO($this->getPdo());
        $problemes = $manager->findAllWithDetail();

        $nbTotal = count($problemes);
        $nbSignales = 0;
        $nbEnCours = 0;
        $nbResolus = 0;
        $nbIdees = 0;

        foreach ($problemes as $probleme) {
            if (!$probleme->getType()) {
                $nbIdees++;
            }

            if ($probleme->getEtat() === 'signalé') {
                $nbSignales++;
            } elseif ($probleme->getEtat() === 'en cours') {
                $nbEnCours++;
            } elseif ($probleme->getEtat() === 'résolu') {
                $nbResolus++;
            }
        }

        $template = $this->getTwig()->load('backoffice.html.twig');
        echo $template->render(array(
            'problemes' => $problemes,
            'nbTotal' => $nbTotal,
            'nbSignales' => $nbSignales,
            'nbEnCours' => $nbEnCours,
            'nbResolus' => $nbResolus,
            'nbIdees' => $nbIdees,
            'menu' => 'backoffice'
        ));
    }
}
