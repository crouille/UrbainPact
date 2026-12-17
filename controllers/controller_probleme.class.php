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

        $filtreType = 'signalements';
        if (isset($_GET['type']) && ($_GET['type'] === 'signalements' || $_GET['type'] === 'idees' || $_GET['type'] === 'tous')) {
            $filtreType = $_GET['type'];
        }

        $filtreEtat = 'a_traiter';
        if (isset($_GET['etat']) && ($_GET['etat'] === 'a_traiter' || $_GET['etat'] === 'signalé' || $_GET['etat'] === 'en cours' || $_GET['etat'] === 'résolu' || $_GET['etat'] === 'tous')) {
            $filtreEtat = $_GET['etat'];
        }

        $filtreCategorie = '';
        if (isset($_GET['categorie']) && is_string($_GET['categorie'])) {
            $filtreCategorie = $_GET['categorie'];
        }

        $manager = new ProblemeDAO($this->getPdo());
        $tousLesProblemes = $manager->findAllWithDetail();

        $nbSignalementsMenu = 0;
        $nbIdeesMenu = 0;
        $nbATraiter = 0;
        $nbSignales = 0;
        $nbEnCours = 0;
        $nbResolus = 0;
        $categories = array();
        $problemesFiltres = array();

        foreach ($tousLesProblemes as $probleme) {
            if ($probleme->getType()) {
                $nbSignalementsMenu++;
            } else {
                $nbIdeesMenu++;
            }

            if ($probleme->getCategories() !== null) {
                foreach ($probleme->getCategories() as $categorie) {
                    $libelle = $categorie->getLibelle();
                    if ($libelle !== null && !in_array($libelle, $categories, true)) {
                        $categories[] = $libelle;
                    }
                }
            }

            $bonType = false;
            if ($filtreType === 'tous') {
                $bonType = true;
            } elseif ($filtreType === 'signalements' && $probleme->getType()) {
                $bonType = true;
            } elseif ($filtreType === 'idees' && !$probleme->getType()) {
                $bonType = true;
            }

            if (!$bonType) {
                continue;
            }

            $etat = $probleme->getEtat();
            if ($etat === 'signalé') {
                $nbSignales++;
                $nbATraiter++;
            } elseif ($etat === 'en cours') {
                $nbEnCours++;
                $nbATraiter++;
            } elseif ($etat === 'résolu') {
                $nbResolus++;
            }

            $bonEtat = false;
            if ($filtreEtat === 'tous') {
                $bonEtat = true;
            } elseif ($filtreEtat === 'a_traiter' && ($etat === 'signalé' || $etat === 'en cours')) {
                $bonEtat = true;
            } elseif ($etat === $filtreEtat) {
                $bonEtat = true;
            }

            if (!$bonEtat) {
                continue;
            }

            $bonneCategorie = ($filtreCategorie === '');
            if (!$bonneCategorie && $probleme->getCategories() !== null) {
                foreach ($probleme->getCategories() as $categorie) {
                    if ($categorie->getLibelle() === $filtreCategorie) {
                        $bonneCategorie = true;
                        break;
                    }
                }
            }

            if ($bonneCategorie) {
                $problemesFiltres[] = $probleme;
            }
        }

        sort($categories);

        $template = $this->getTwig()->load('backoffice.html.twig');
        echo $template->render(array(
            'problemes' => $problemesFiltres,
            'nbSignalementsMenu' => $nbSignalementsMenu,
            'nbIdeesMenu' => $nbIdeesMenu,
            'nbATraiter' => $nbATraiter,
            'nbSignales' => $nbSignales,
            'nbEnCours' => $nbEnCours,
            'nbResolus' => $nbResolus,
            'categories' => $categories,
            'filtreType' => $filtreType,
            'filtreEtat' => $filtreEtat,
            'filtreCategorie' => $filtreCategorie,
            'menu' => 'backoffice'
        ));
    }
}
