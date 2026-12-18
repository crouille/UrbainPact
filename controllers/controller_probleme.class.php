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
        $type = isset($_GET['type']) ? $_GET['type'] : null;
        $manager = new ProblemeDAO($this->getPdo());

        if ($type == 'idees') {
            $problemes = $manager->findByTypeWithDetail(false);
            $menu = 'idees';
        } else {
            $problemes = $manager->findByTypeWithDetail(true);
            $menu = 'problemes';
        }

        $template = $this->getTwig()->load('problemes.html.twig');
        echo $template->render(array(
            'problemes' => $problemes,
            'menu' => $menu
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

    /**
     * @brief Affiche la carte des signalements, ou celle des idées si type=idees.
     *
     * @details Comme lister() : le paramètre GET type choisit les problèmes affichés
     * (signalements par défaut, idées si type vaut 'idees'). Les problèmes sont
     * transformés en tableau simple (latitude, longitude, titre, type, état, adresse)
     * pour que le JavaScript de la carte puisse placer un marqueur par problème.
     * Les objets ne sont pas envoyés tels quels : leurs attributs privés
     * ne passeraient pas dans json_encode.
     *
     * @throws \Exception Si une erreur survient lors du chargement du template Twig.
     */
    public function carte(): void
    {
        $type = isset($_GET['type']) ? $_GET['type'] : null;
        $manager = new ProblemeDAO($this->getPdo());

        if ($type == 'idees') {
            $problemes = $manager->findByTypeWithDetail(false);
            $menu = 'idees';
        } else {
            $problemes = $manager->findByTypeWithDetail(true);
            $menu = 'problemes';
        }

        $points = [];
        foreach ($problemes as $probleme) {
            $coordonnees = $probleme->getCoordonnees();
            $adresse = $probleme->getAdresse();

            $points[] = [
                'id' => $probleme->getIdProbleme(),
                'latitude' => $coordonnees->getLatitude(),
                'longitude' => $coordonnees->getLongitude(),
                'titre' => $probleme->getTitre(),
                'signalement' => $probleme->getType(),
                'etat' => $probleme->getEtat(),
                'adresse' => $adresse === null ? null : trim($adresse->getNumeroRue() . ' ' . $adresse->getLibelleRue() . ', ' . $adresse->getCodePostal() . ' ' . $adresse->getVille())
            ];
        }

        $template = $this->getTwig()->load('carte.html.twig');
        echo $template->render(array(
            'points' => $points,
            'menu' => $menu
        ));
    }

    public function backoffice(): void
    {
        $this->verifierAccesBackoffice();
        $filtres = $this->lireFiltresBackoffice();

        $manager = new ProblemeDAO($this->getPdo());
        $tousLesProblemes = $manager->findAllWithDetail();
        $donnees = $this->preparerDonneesBackoffice($tousLesProblemes, $filtres);

        $template = $this->getTwig()->load('backoffice.html.twig');
        echo $template->render($donnees);
    }

    private function verifierAccesBackoffice(): void
    {
        if (!isset($_SESSION['utilisateur'])) {
            header('Location: index.php?controleur=utilisateur&methode=afficherConnexion');
            exit;
        }

        if (!isset($_SESSION['utilisateur']['role']) || ($_SESSION['utilisateur']['role'] !== 'admin' && $_SESSION['utilisateur']['role'] !== 'agent')) {
            header('Location: index.php');
            exit;
        }
    }

    private function lireFiltresBackoffice(): array
    {
        $type = 'signalements';
        if (isset($_GET['type']) && ($_GET['type'] === 'signalements' || $_GET['type'] === 'idees' || $_GET['type'] === 'tous')) {
            $type = $_GET['type'];
        }

        $etat = 'a_traiter';
        if (isset($_GET['etat']) && ($_GET['etat'] === 'a_traiter' || $_GET['etat'] === 'signalé' || $_GET['etat'] === 'en cours' || $_GET['etat'] === 'résolu' || $_GET['etat'] === 'tous')) {
            $etat = $_GET['etat'];
        }

        $categorie = '';
        if (isset($_GET['categorie']) && is_string($_GET['categorie'])) {
            $categorie = $_GET['categorie'];
        }

        return array(
            'type' => $type,
            'etat' => $etat,
            'categorie' => $categorie
        );
    }

    private function preparerDonneesBackoffice(array $tousLesProblemes, array $filtres): array
    {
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
            if ($filtres['type'] === 'tous') {
                $bonType = true;
            } elseif ($filtres['type'] === 'signalements' && $probleme->getType()) {
                $bonType = true;
            } elseif ($filtres['type'] === 'idees' && !$probleme->getType()) {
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
            if ($filtres['etat'] === 'tous') {
                $bonEtat = true;
            } elseif ($filtres['etat'] === 'a_traiter' && ($etat === 'signalé' || $etat === 'en cours')) {
                $bonEtat = true;
            } elseif ($etat === $filtres['etat']) {
                $bonEtat = true;
            }
            if (!$bonEtat) {
                continue;
            }

            $bonneCategorie = ($filtres['categorie'] === '');
            if (!$bonneCategorie && $probleme->getCategories() !== null) {
                foreach ($probleme->getCategories() as $categorie) {
                    if ($categorie->getLibelle() === $filtres['categorie']) {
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

        return array(
            'problemes' => $problemesFiltres,
            'nbSignalementsMenu' => $nbSignalementsMenu,
            'nbIdeesMenu' => $nbIdeesMenu,
            'nbATraiter' => $nbATraiter,
            'nbSignales' => $nbSignales,
            'nbEnCours' => $nbEnCours,
            'nbResolus' => $nbResolus,
            'categories' => $categories,
            'filtreType' => $filtres['type'],
            'filtreEtat' => $filtres['etat'],
            'filtreCategorie' => $filtres['categorie'],
            'menu' => 'backoffice'
        );
    }
}
