<?php

/**
 * @brief Utilisateur de l'application (table up_utilisateur) : citoyen, agent ou administrateur.
 * @details Classe métier sans accès à la base : la lecture et l'écriture passent par UtilisateurDao.
 */
class Utilisateur {
    /** @brief Identifiant de l'utilisateur (idUtilisateur), null tant qu'il n'est pas en base. */
    private ?int $id;
    /** @brief Rôle de l'utilisateur : citoyen, agent ou admin. */
    private ?string $role;
    /** @brief Prénom de l'utilisateur. */
    private ?string $prenom;
    /** @brief Nom de l'utilisateur. */
    private ?string $nom;
    /** @brief Date de naissance de l'utilisateur. */
    private ?DateTime $dateNaissance;
    /** @brief Adresse e-mail, unique, qui sert d'identifiant de connexion. */
    private ?string $email;
    /** @brief Hash du mot de passe produit par password_hash(), jamais le mot de passe en clair. */
    private ?string $motDePasse;
    /** @brief Adresse où habite l'utilisateur (relation habiter). */
    private ?Adresse $adresse;

    /**
     * @brief Constructeur, tous les paramètres sont facultatifs.
     * @param int|null $id Identifiant (null tant que l'utilisateur n'est pas en base)
     * @param string|null $role Rôle (null : la base applique 'citoyen' à l'inscription)
     * @param string|null $prenom Prénom
     * @param string|null $nom Nom
     * @param DateTime|null $dateNaissance Date de naissance
     * @param string|null $email Adresse e-mail
     * @param string|null $motDePasse Hash du mot de passe
     * @param Adresse|null $adresse Adresse où habite l'utilisateur
     */
    public function __construct(?int $id = null, ?string $role = null, ?string $prenom = null, ?string $nom = null,
                                ?DateTime $dateNaissance = null, ?string $email = null, ?string $motDePasse = null,
                                ?Adresse $adresse = null) {
        $this->id = $id;
        $this->role = $role;
        $this->prenom = $prenom;
        $this->nom = $nom;
        $this->dateNaissance = $dateNaissance;
        $this->email = $email;
        $this->motDePasse = $motDePasse;
        $this->adresse = $adresse;
    }

    /**
     * @brief Donne l'attribut id.
     * @return int|null Identifiant de l'utilisateur (idUtilisateur), null tant qu'il n'est pas en base
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @brief Modifie l'attribut id.
     * @param int|null $id Identifiant de l'utilisateur (idUtilisateur), null tant qu'il n'est pas en base
     * @return void
     */
    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    /**
     * @brief Donne l'attribut role.
     * @return string|null Rôle de l'utilisateur : citoyen, agent ou admin
     */
    public function getRole(): ?string
    {
        return $this->role;
    }

    /**
     * @brief Modifie l'attribut role.
     * @param string|null $role Rôle de l'utilisateur : citoyen, agent ou admin
     * @return void
     */
    public function setRole(?string $role): void
    {
        $this->role = $role;
    }

    /**
     * @brief Donne l'attribut prenom.
     * @return string|null Prénom de l'utilisateur
     */
    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    /**
     * @brief Modifie l'attribut prenom.
     * @param string|null $prenom Prénom de l'utilisateur
     * @return void
     */
    public function setPrenom(?string $prenom): void
    {
        $this->prenom = $prenom;
    }

    /**
     * @brief Donne l'attribut email.
     * @return string|null Adresse e-mail, unique, qui sert d'identifiant de connexion
     */
    public function getEmail(): ?string
    {
        return $this->email;
    }

    /**
     * @brief Modifie l'attribut email.
     * @param string|null $email Adresse e-mail, unique, qui sert d'identifiant de connexion
     * @return void
     */
    public function setEmail(?string $email): void
    {
        $this->email = $email;
    }

    /**
     * @brief Donne l'attribut motDePasse.
     * @return string|null Hash du mot de passe produit par password_hash(), jamais le mot de passe en clair
     */
    public function getMotDePasse(): ?string
    {
        return $this->motDePasse;
    }

    /**
     * @brief Modifie l'attribut motDePasse.
     * @param string|null $motDePasse Hash du mot de passe produit par password_hash(), jamais le mot de passe en clair
     * @return void
     */
    public function setMotDePasse(?string $motDePasse): void
    {
        $this->motDePasse = $motDePasse;
    }

    /**
     * @brief Donne l'attribut dateNaissance.
     * @return DateTime|null Date de naissance de l'utilisateur
     */
    public function getDateNaissance(): ?DateTime
    {
        return $this->dateNaissance;
    }

    /**
     * @brief Modifie l'attribut dateNaissance.
     * @param DateTime|null $dateNaissance Date de naissance de l'utilisateur
     * @return void
     */
    public function setDateNaissance(?DateTime $dateNaissance): void
    {
        $this->dateNaissance = $dateNaissance;
    }

    /**
     * @brief Donne l'attribut nom.
     * @return string|null Nom de l'utilisateur
     */
    public function getNom(): ?string
    {
        return $this->nom;
    }

    /**
     * @brief Modifie l'attribut nom.
     * @param string|null $nom Nom de l'utilisateur
     * @return void
     */
    public function setNom(?string $nom): void
    {
        $this->nom = $nom;
    }
    /**
     * @brief Donne l'attribut adresse.
     * @return Adresse|null Adresse où habite l'utilisateur (relation habiter)
     */
    public function getAdresse(): ?Adresse
    {
        return $this->adresse;
    }

    /**
     * @brief Modifie l'attribut adresse.
     * @param Adresse|null $adresse Adresse où habite l'utilisateur (relation habiter)
     * @return void
     */
    public function setAdresse(?Adresse $adresse): void
    {
        $this->adresse = $adresse;
    }
}