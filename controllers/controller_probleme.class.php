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
}
