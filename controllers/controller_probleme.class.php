<?php

use TWIG\Loader\FilesystemLoader;
use TWIG\Environment;

class ControllerProbleme extends Controller
{
    /** @brief États qu'un problème peut avoir, dans l'ordre des filtres. */
    private const ETATS = ['signalé', 'en cours', 'résolu'];

    /** @brief Périodes proposées dans le filtre, en mois (0 = depuis le début). */
    private const PERIODES = [1 => 'Le dernier mois', 3 => '3 derniers mois', 6 => '6 derniers mois', 12 => '12 derniers mois', 0 => 'Depuis le début'];

    /** @brief Icône Material de chaque catégorie, comme dans la maquette. */
    private const ICONES_CATEGORIES = ['Voirie' => 'road', 'Éclairage public' => 'lightbulb', 'Propreté' => 'delete', 'Espaces verts' => 'park', 'Mobilier urbain' => 'chair', 'Signalisation' => 'traffic'];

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

    /**
     * @brief Affiche la liste des signalements, ou celle des idées si type=idees, filtrée.
     *
     * @details Les filtres (état, catégories, période) sont lus dans l'URL par preparerProblemesFiltres().
     *
     * @throws \Exception Si une erreur survient lors du chargement du template Twig.
     */
    public function lister(): void
    {
        $template = $this->getTwig()->load('problemes.html.twig');
        echo $template->render($this->preparerProblemesFiltres());
    }

    /**
     * @brief Charge les problèmes du type demandé et leur applique les filtres de l'URL.
     *
     * @details Sert à la liste et à la carte, pour qu'elles montrent toujours les mêmes problèmes.
     * Le nombre affiché à côté de chaque catégorie compte les problèmes qui passent les
     * filtres d'état et de période, comme dans la maquette.
     *
     * @return array Données pour Twig : problemes, categories (libellé => nombre), filtres,
     *               periodes, icones, requeteFiltres (pour les onglets Liste / Carte) et menu
     */
    private function preparerProblemesFiltres(): array
    {
        $idees = isset($_GET['type']) && $_GET['type'] === 'idees';
        $manager = new ProblemeDAO($this->getPdo());
        $problemes = $manager->findByTypeWithDetail(!$idees);
        $filtres = $this->lireFiltres();

        // Toutes les catégories de la base, même celles sans problème (nombre 0)
        $categories = [];
        $categorieDao = new CategorieDao($this->getPdo());
        foreach ($categorieDao->findAll() as $categorie) {
            $categories[$categorie->getLibelle()] = 0;
        }
        $filtres['categories'] = array_values(array_intersect($filtres['categories'], array_keys($categories)));

        $parEtatEtPeriode = $this->filtrerProblemes($problemes, $filtres['etats'], $filtres['periode'], []);
        foreach ($parEtatEtPeriode as $probleme) {
            foreach ($probleme->getCategories() ?? [] as $categorie) {
                if (isset($categories[$categorie->getLibelle()])) {
                    $categories[$categorie->getLibelle()]++;
                }
            }
        }

        $requete = ['etat' => $filtres['etats'], 'categorie' => $filtres['categories'], 'periode' => $filtres['periode']];
        if ($idees) {
            $requete = ['type' => 'idees'] + $requete;
        }

        return array(
            'problemes' => $this->filtrerProblemes($parEtatEtPeriode, $filtres['etats'], 0, $filtres['categories']),
            'categories' => $categories,
            'filtres' => $filtres,
            'etatsPossibles' => self::ETATS,
            'periodes' => self::PERIODES,
            'icones' => self::ICONES_CATEGORIES,
            'requeteFiltres' => http_build_query($requete),
            'menu' => $idees ? 'idees' : 'problemes'
        );
    }

    /**
     * @brief Lit les filtres de la liste et de la carte dans l'URL (GET).
     *
     * @details Seules les valeurs connues sont gardées : un état ou une période inventés sont ignorés.
     * Sans formulaire envoyé, on montre ce qui reste à traiter sur les 12 derniers mois.
     * Le select de la période est toujours envoyé avec le formulaire : sa présence
     * permet de savoir que l'utilisateur a décoché tous les états, plutôt que d'appliquer le défaut.
     *
     * @return array Filtres validés : etats (liste), categories (liste de libellés à vérifier), periode (mois, 0 = tout)
     */
    private function lireFiltres(): array
    {
        $formulaireEnvoye = isset($_GET['periode']);

        $etats = ['signalé', 'en cours'];
        if ($formulaireEnvoye) {
            $etatsDemandes = isset($_GET['etat']) && is_array($_GET['etat']) ? array_filter($_GET['etat'], 'is_string') : [];
            $etats = array_values(array_intersect(self::ETATS, $etatsDemandes));
        }

        $categories = [];
        if (isset($_GET['categorie']) && is_array($_GET['categorie'])) {
            $categories = array_values(array_filter($_GET['categorie'], 'is_string'));
        }

        // ctype_digit : sinon (int) 'abc' vaudrait 0, c'est-à-dire « depuis le début »
        $periode = $formulaireEnvoye && is_string($_GET['periode']) && ctype_digit($_GET['periode']) ? (int) $_GET['periode'] : 12;
        if (!array_key_exists($periode, self::PERIODES)) {
            $periode = 12;
        }

        return array(
            'etats' => $etats,
            'categories' => $categories,
            'periode' => $periode
        );
    }

    /**
     * @brief Garde les problèmes qui ont un des états, sont assez récents et ont une des catégories.
     *
     * @param array $problemes Problèmes à filtrer
     * @param array $etats États acceptés
     * @param int $periode Nombre de mois en arrière (0 = pas de limite de date)
     * @param array $categories Libellés acceptés (liste vide = toutes les catégories, même aucune)
     * @return array Les problèmes qui passent les trois filtres
     */
    private function filtrerProblemes(array $problemes, array $etats, int $periode, array $categories): array
    {
        $dateMin = $periode === 0 ? null : new DateTime('-' . $periode . ' months');
        $resultat = [];

        foreach ($problemes as $probleme) {
            if (!in_array($probleme->getEtat(), $etats, true)) {
                continue;
            }
            if ($dateMin !== null && $probleme->getDateHeure() < $dateMin) {
                continue;
            }

            $bonneCategorie = count($categories) === 0;
            foreach ($probleme->getCategories() ?? [] as $categorie) {
                if (in_array($categorie->getLibelle(), $categories, true)) {
                    $bonneCategorie = true;
                }
            }
            if ($bonneCategorie) {
                $resultat[] = $probleme;
            }
        }
        return $resultat;
    }

    /**
     * @brief Affiche la page d'accueil du site.
     *
     * @details Récupère les problèmes depuis la base de données, calcule le nombre
     * de signalements, de problèmes résolus et d'idées, prépare les points de la carte
     * (signalements non résolus), puis affiche le template Twig 'accueil.html.twig'.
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
        // Carte « près de vous » : les signalements qui restent à traiter
        $aTraiter = [];

        foreach ($problemes as $probleme) {
            if ($probleme->getType()) {
                $nbSignalements++;
                if ($probleme->getEtat() !== 'résolu') {
                    $aTraiter[] = $probleme;
                }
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
            'points' => $this->preparerPoints($aTraiter),
            'nbSignalements' => $nbSignalements,
            'nbResolus' => $nbResolus,
            'nbIdees' => $nbIdees,
            'menu' => 'accueil'
        ));
    }

    public function afficherFormulaireProbleme(array $erreurs = [], array $saisie = []): void
    {
        $type = 1;
        $template = $this->getTwig()->load('probleme_formulaire.html.twig');
        echo $template->render([
            'type' => $type,
            'erreurs' => $erreurs,
            'saisie' => $saisie,
            'menu' => 'ajouterProbleme'
        ]);
    }

    public function afficherFormulaireIdee(array $erreurs = [], array $saisie = []): void
    {
        $type = 0;
        $template = $this->getTwig()->load('probleme_formulaire.html.twig');
        echo $template->render([
            'type' => $type,
            'erreurs' => $erreurs,
            'saisie' => $saisie,
            'menu' => 'ajouterProbleme'
        ]);
    }
    
    public function ajouterProbleme()
    {
        $post = $this->getPost();

        $saisie = [];
        foreach (['titre', 'description', 'type', 'latitude', 'longitude', 'numeroRue', 'libelleRue', 'complementAdresse', 'codePostal', 'ville'] as $champ) {
            $saisie[$champ] = is_string($post[$champ] ?? null) ? trim($post[$champ]) : '';
        }

        if(strlen($post['titre']) < 8){
            $erreurs[] = "Titre trop court, 8 caractères minimum autorisés";
        }

        if(strlen($post['description']) < 50){
            $erreurs[] = "Description trop courte, 50 caractères minimum autorisés";
        }

        if(!empty($erreurs)){
            if($post['type'] == 1){
                $this->afficherFormulaireProbleme($erreurs, $saisie);
            }
            else{
                $this->afficherFormulaireIdee($erreurs, $saisie);
            }
        }

        $coordonnees = new Coordonnees(
            null,
            $saisie['latitude'],
            $saisie['longitude']
        );

        $adresse = new Adresse(
            null,
            $saisie['numeroRue'] === '' ? null : (int) $saisie['numeroRue'],
            $saisie['libelleRue'],
            $saisie['complementAdresse'] === '' ? null : $saisie['complementAdresse'],
            $saisie['codePostal'],
            $saisie['ville']
        );

        $categories = [];
        foreach($post['categories'] as $libelleCategorie){
            $categorie = new Categorie(null, $libelleCategorie);
            $categories[] = $categorie;
        }

        $probleme = new Probleme(
            null,
            $saisie['titre'],
            $saisie['description'],
            new DateTime(),
            $saisie['type'] === '' ? null : (int) $saisie['type'],
            "signalé",
            null,
            null,
            $coordonnees,
            $adresse,
            $categories           
        );

        $manager = new ProblemeDAO($this->getPdo());
        try {
            $manager->enregistrerProbleme($probleme);
        } catch(PDOException $e){
            throw $e;
        }

        header('Location: index.php?controleur=probleme&methode=lister');
    }
    
    /**
     * @brief Affiche la carte des signalements, ou celle des idées si type=idees, filtrée.
     *
     * @details Comme lister() : mêmes problèmes, mêmes filtres (preparerProblemesFiltres()).
     * Les problèmes sont transformés en tableau simple (latitude, longitude, titre, type,
     * état, adresse) pour que le JavaScript de la carte puisse placer un marqueur par problème.
     * Les objets ne sont pas envoyés tels quels : leurs attributs privés
     * ne passeraient pas dans json_encode.
     *
     * @throws \Exception Si une erreur survient lors du chargement du template Twig.
     */
    public function carte(): void
    {
        $donnees = $this->preparerProblemesFiltres();
        $donnees['points'] = $this->preparerPoints($donnees['problemes']);

        $template = $this->getTwig()->load('carte.html.twig');
        echo $template->render($donnees);
    }

    /**
     * @brief Transforme des problèmes en points pour la carte (js/carte.js).
     *
     * @details Un tableau simple par problème : latitude, longitude, titre, type, état, adresse.
     * Les objets ne sont pas envoyés tels quels : leurs attributs privés ne passeraient pas dans json_encode.
     *
     * @param array $problemes Problèmes avec leurs coordonnées (findAllWithDetail ou findByTypeWithDetail)
     * @return array Un point par problème
     */
    private function preparerPoints(array $problemes): array
    {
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
        return $points;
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
