<?php

use TWIG\Loader\FilesystemLoader;
use TWIG\Environment;

class ControllerUtilisateur extends Controller
{
    // Constructeur
    public function __construct(FilesystemLoader $l, Environment $t)
    {
        parent::__construct($l, $t);
    }

    // Méthodes spécifiques
    public function afficherConnexion(?string $erreur = null, string $email = ''): void
    {
        $template = $this->getTwig()->load('connexion.html.twig');
        echo $template->render([
            'erreur' => $erreur,
            'email' => $email,
            'menu' => 'connexion',
            'inscriptionReussie' => ($this->getGet()['inscription'] ?? '') === 'ok',
        ]);
    }
    public function traiterConnexion(): void
    {
        $post = $this->getPost() ?? []; // si _POST est vide ça affecte un tableau vide
        $email = trim($post['email'] ?? ''); // si email est vide ça affecte une chaîne vide
        $motDePasse = $post['mot_de_passe'] ?? ''; // si mot_de_passe est vide ça affecte une chaîne vide

        // valider l'email côté serveur
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $motDePasse === '') {
            $this->afficherConnexion('Saisissez une adresse e-mail valide et votre mot de passe.', $email);
            return;
        }

        $manager = new UtilisateurDao($this->getPdo());
        $utilisateur = $manager->findByEmail($email);

        if ($utilisateur !== null && password_verify($motDePasse, $utilisateur->getMotDePasse())) {
            session_regenerate_id(true);
            $_SESSION['utilisateur'] = [
                'id' => $utilisateur->getId(),
                'prenom' => $utilisateur->getPrenom(),
                'nom' => $utilisateur->getNom(),
                'role' => $utilisateur->getRole()
            ];
            header('Location: index.php?controleur=probleme&methode=lister');
            exit;
        }
        else {
            $this->afficherConnexion('Adresse email ou mot de passe incorrect.', $email);
        }
    }
    public function deconnecter(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $parametres = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $parametres['path'], $parametres['domain'],
                $parametres['secure'], $parametres['httponly']);
        }
        session_destroy();
        header('Location: index.php');
        exit;
    }

    public function afficherInscription(array $erreurs = [], array $saisie = []): void
    {
        $template = $this->getTwig()->load('inscription.html.twig');
        echo $template->render([
            'erreurs' => $erreurs,
            'saisie' => $saisie,
            'menu' => 'inscription'
        ]);
    }

    public function traiterInscription(): void
    {
        $post = $this->getPost() ?? [];

        $saisie = [];
        foreach (['prenom', 'nom', 'dateNaissance', 'email', 'numeroRue', 'libelleRue', 'complementAdresse', 'codePostal', 'ville'] as $champ) {
            $saisie[$champ] = is_string($post[$champ] ?? null) ? trim($post[$champ]) : '';
        }
        $motDePasse = is_string($post['mot_de_passe'] ?? null) ? $post['mot_de_passe'] : '';
        $confirmation = is_string($post['confirmation'] ?? null) ? $post['confirmation'] : '';

        $validator = new Validator($this->reglesInscription());
        $erreurs = $validator->valider($saisie + ['mot_de_passe' => $motDePasse]) ? [] : $validator->getMessagesErreurs();

        if ($motDePasse !== $confirmation) {
            $erreurs[] = 'Les deux mots de passe ne sont pas identiques.';
        }

        $dateNaissance = DateTime::createFromFormat('!Y-m-d', $saisie['dateNaissance']);
        if (empty($erreurs) && ($dateNaissance === false || $dateNaissance->format('Y-m-d') !== $saisie['dateNaissance'])) {
            $erreurs[] = "La date de naissance n'existe pas.";
        }

        $managerUtilisateur = new UtilisateurDao($this->getPdo());
        if (empty($erreurs) && $managerUtilisateur->findByEmail($saisie['email']) !== null) {
            $erreurs[] = 'Un compte existe déjà avec cette adresse e-mail.';
        }

        if (!empty($erreurs)) {
            $this->afficherInscription($erreurs, $saisie);
            return;
        }

        $adresse = new Adresse(
            null,
            $saisie['numeroRue'] === '' ? null : (int) $saisie['numeroRue'],
            $saisie['libelleRue'],
            $saisie['complementAdresse'] === '' ? null : $saisie['complementAdresse'],
            $saisie['codePostal'],
            $saisie['ville']
        );
        $utilisateur = new Utilisateur(null, null, $saisie['prenom'], $saisie['nom'], $dateNaissance,
            $saisie['email'], password_hash($motDePasse, PASSWORD_DEFAULT), $adresse);

        $managerUtilisateur->enregistrerUtilisateur($utilisateur);

        header('Location: index.php?controleur=utilisateur&methode=afficherConnexion&inscription=ok');
        exit;
    }


    private function reglesInscription(): array
    {
        $formatNomPropre = "/^[a-zA-ZÀ-ÿ' -]+$/u";

        return [
            'prenom' => ['libelle' => 'Prénom', 'obligatoire' => true, 'longueur_max' => 100, 'format' => $formatNomPropre],
            'nom' => ['libelle' => 'Nom', 'obligatoire' => true, 'longueur_max' => 100, 'format' => $formatNomPropre],
            'dateNaissance' => ['libelle' => 'Date de naissance', 'obligatoire' => true, 'format' => '/^\d{4}-\d{2}-\d{2}$/',
                'plage_min' => '1900-01-01', 'plage_max' => date('Y-m-d')],
            'email' => ['libelle' => 'Adresse e-mail', 'obligatoire' => true, 'longueur_max' => 100, 'format' => FILTER_VALIDATE_EMAIL],
            'numeroRue' => ['libelle' => 'Numéro', 'obligatoire' => false, 'format' => '/^\d{1,5}$/'],
            'libelleRue' => ['libelle' => 'Rue', 'obligatoire' => true, 'longueur_max' => 100],
            'complementAdresse' => ['libelle' => "Complément d'adresse", 'obligatoire' => false, 'longueur_max' => 100],
            'codePostal' => ['libelle' => 'Code postal', 'obligatoire' => true, 'format' => '/^\d{5}$/'],
            'ville' => ['libelle' => 'Ville', 'obligatoire' => true, 'longueur_max' => 100, 'format' => $formatNomPropre],
            'mot_de_passe' => ['libelle' => 'Mot de passe', 'obligatoire' => true, 'longueur_max' => 72,
                'format' => '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/D'],
        ];
    }
}
