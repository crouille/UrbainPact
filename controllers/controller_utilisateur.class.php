<?php

use TWIG\Loader\FilesystemLoader;
use TWIG\Environment;

/**
 * @brief Contrôleur des comptes utilisateurs : connexion, déconnexion et inscription.
 * @details Chaque méthode publique correspond à une page ou à un traitement de formulaire,
 *          appelé par index.php?controleur=utilisateur&methode= suivi du nom de la méthode.
 *          Les méthodes afficher... montrent un formulaire, les méthodes traiter... reçoivent
 *          son envoi (POST), valident les données côté serveur puis redirigent.
 */
class ControllerUtilisateur extends Controller
{
    /**
     * @brief Constructeur, transmet le chargeur et l'environnement Twig au contrôleur parent.
     * @param FilesystemLoader $l Chargeur des templates Twig
     * @param Environment $t Environnement Twig
     */
    public function __construct(FilesystemLoader $l, Environment $t)
    {
        parent::__construct($l, $t);
    }

    /**
     * @brief Affiche le formulaire de connexion.
     * @details Affiche aussi le message de succès quand on arrive depuis une inscription
     *          réussie (paramètre GET inscription=ok).
     * @param string|null $erreur Message d'erreur de la tentative précédente, null s'il n'y en a pas
     * @param string $email Adresse e-mail déjà saisie, pour pré-remplir le champ
     * @return void
     */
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
    /**
     * @brief Traite le formulaire de connexion.
     * @details Vérifie le format de l'e-mail, cherche l'utilisateur en base puis compare le mot de passe
     *          saisi à son hash avec password_verify(). En cas de succès, l'identifiant de session est
     *          régénéré (protection contre la fixation de session), les informations utiles sont mises
     *          en session et l'utilisateur est redirigé vers la liste des problèmes.
     *          En cas d'échec, le message ne précise pas si c'est l'e-mail ou le mot de passe qui est faux.
     * @return void
     */
    public function traiterConnexion(): void
    {
        $post = $this->getPost() ?? []; // si _POST est vide ça affecte un tableau vide
        $email = is_string($post['email'] ?? null) ? trim($post['email']) : '';
        $motDePasse = is_string($post['mot_de_passe'] ?? null) ? $post['mot_de_passe'] : '';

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
    /**
     * @brief Déconnecte l'utilisateur puis redirige vers l'accueil.
     * @details Vide la session, supprime le cookie de session côté navigateur
     *          et détruit la session côté serveur.
     * @return void
     */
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

    /**
     * @brief Affiche le formulaire d'inscription.
     * @param array $erreurs Messages d'erreur de la soumission précédente (vide au premier affichage)
     * @param array $saisie Valeurs déjà saisies, pour pré-remplir le formulaire (jamais le mot de passe)
     * @return void
     */
    public function afficherInscription(array $erreurs = [], array $saisie = []): void
    {
        $template = $this->getTwig()->load('inscription.html.twig');
        echo $template->render([
            'erreurs' => $erreurs,
            'saisie' => $saisie,
            'menu' => 'inscription'
        ]);
    }

    /**
     * @brief Traite le formulaire d'inscription.
     * @details Valide toutes les données côté serveur (les contrôles HTML5 ne sont qu'un confort),
     *          vérifie que la date de naissance existe et que l'e-mail n'est pas déjà utilisé.
     *          En cas d'erreur, réaffiche le formulaire avec les messages et la saisie.
     *          Sinon, hache le mot de passe avec password_hash(), enregistre l'utilisateur et son
     *          adresse, puis redirige vers la connexion (Post/Redirect/Get).
     * @return void
     * @throws PDOException Si l'enregistrement en base échoue
     */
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

        // bcrypt ignore tout ce qui dépasse 72 octets : on compte des octets (strlen), pas des caractères
        if (strlen($motDePasse) > 72) {
            $erreurs[] = 'Le mot de passe est trop long (72 caractères sans accent au maximum, moins avec des accents ou des symboles).';
        }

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

        try {
            $managerUtilisateur->enregistrerUtilisateur($utilisateur);
        } catch (PDOException $e) {
            // 1062 = doublon sur une clé UNIQUE : deux inscriptions avec le même e-mail en même temps
            if (($e->errorInfo[1] ?? null) !== 1062) {
                throw $e;
            }
            $this->afficherInscription(['Un compte existe déjà avec cette adresse e-mail.'], $saisie);
            return;
        }

        header('Location: index.php?controleur=utilisateur&methode=afficherConnexion&inscription=ok');
        exit;
    }


    /**
     * @brief Donne les règles de validation du formulaire d'inscription, pour la classe Validator.
     * @details Les longueurs maximales sont celles des colonnes de up_utilisateur et up_adresse.
     *          Le mot de passe suit la règle de robustesse de l'atelier authentification et est
     *          limité à 72 caractères, car bcrypt ignore ce qui dépasse 72 octets.
     * @return array Règles indexées par le nom des champs du formulaire
     */
    private function reglesInscription(): array
    {
        // Lettres de tous les alphabets, séparées par UN apostrophe (droit ou typographique), espace ou tiret
        $formatNomPropre = "/^\p{L}+(?:['’ -]\p{L}+)*$/uD";
        // Tout sauf les caractères de contrôle (bip, retour chariot, séquences de terminal...)
        $formatTexteLibre = '/^[^\p{Cc}]+$/uD';

        return [
            'prenom' => ['libelle' => 'Prénom', 'obligatoire' => true, 'longueur_max' => 100, 'format' => $formatNomPropre],
            'nom' => ['libelle' => 'Nom', 'obligatoire' => true, 'longueur_max' => 100, 'format' => $formatNomPropre],
            'dateNaissance' => ['libelle' => 'Date de naissance', 'obligatoire' => true, 'format' => '/^\d{4}-\d{2}-\d{2}$/',
                'plage_min' => '1900-01-01', 'plage_max' => date('Y-m-d')],
            'email' => ['libelle' => 'Adresse e-mail', 'obligatoire' => true, 'longueur_max' => 100, 'format' => FILTER_VALIDATE_EMAIL],
            'numeroRue' => ['libelle' => 'Numéro', 'obligatoire' => false, 'format' => '/^[1-9]\d{0,4}$/'],
            'libelleRue' => ['libelle' => 'Rue', 'obligatoire' => true, 'longueur_max' => 100, 'format' => $formatTexteLibre],
            'complementAdresse' => ['libelle' => "Complément d'adresse", 'obligatoire' => false, 'longueur_max' => 100, 'format' => $formatTexteLibre],
            'codePostal' => ['libelle' => 'Code postal', 'obligatoire' => true, 'format' => '/^\d{5}$/'],
            'ville' => ['libelle' => 'Ville', 'obligatoire' => true, 'longueur_max' => 100, 'format' => $formatNomPropre],
            'mot_de_passe' => ['libelle' => 'Mot de passe', 'obligatoire' => true,
                'format' => '/^(?=.*\p{Ll})(?=.*\p{Lu})(?=.*\d)(?=.*[^\p{L}\p{N}])[^\p{Cc}]{12,}$/uD'],
        ];
    }
}
