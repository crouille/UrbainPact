<?php

/**
 * @brief Accès à la table up_utilisateur (DAO) : lecture des comptes et inscription.
 * @details Toutes les requêtes sont préparées. Le préfixe des tables vient de la configuration
 *          (database.prefixe).
 */
class UtilisateurDao
{
    /** @brief Colonnes lues dans up_utilisateur (jamais de SELECT *). */
    private const COLONNES = "idUtilisateur, role, prenom, nom, dateNaissance, email, mdp";

    /** @brief Connexion à la base de données. */
    private ?PDO $pdo;

    /**
     * @brief Constructeur.
     * @param PDO|null $pdo Connexion à la base de données
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo;
    }

    /**
     * @brief Donne la connexion à la base de données.
     * @return PDO|null Connexion utilisée par le DAO
     */
    public function getPdo(): ?PDO
    {
        return $this->pdo;
    }

    /**
     * @brief Modifie la connexion à la base de données.
     * @param PDO|null $pdo Nouvelle connexion
     * @return void
     */
    public function setPdo(?PDO $pdo): void
    {
        $this->pdo = $pdo;
    }

    /**
     * @brief Cherche un utilisateur par son identifiant.
     * @param int $id Identifiant de l'utilisateur (idUtilisateur)
     * @return Utilisateur|null L'utilisateur trouvé, ou null s'il n'existe pas
     */
    public function find(int $id): ?Utilisateur
    {
        $sql = "SELECT " . self::COLONNES . " FROM " . Config::get('database')['prefixe'] . "utilisateur WHERE idUtilisateur = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute(['id' => $id]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $ligne = $pdoStatement->fetch();
        // fetch() renvoie false (et non null) quand il n'y a pas de résultat
        return $ligne === false ? null : $this->hydrate($ligne);
    }

    /**
     * @brief Cherche un utilisateur par son adresse e-mail.
     * @details Sert à la connexion (retrouver le compte et son hash de mot de passe)
     *          et à l'inscription (vérifier qu'un e-mail n'est pas déjà utilisé).
     * @param string $email Adresse e-mail recherchée
     * @return Utilisateur|null L'utilisateur trouvé, ou null s'il n'existe pas
     */
    public function findByEmail(string $email): ?Utilisateur
    {
        $sql = "SELECT " . self::COLONNES . " FROM " . Config::get('database')['prefixe'] . "utilisateur WHERE email = :email";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute(['email' => $email]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $ligne = $pdoStatement->fetch();
        return $ligne === false ? null : $this->hydrate($ligne);
    }

    /**
     * @brief Construit un objet Utilisateur à partir d'une ligne de résultat SQL.
     * @param array $ligne Ligne associative (FETCH_ASSOC) contenant les colonnes de COLONNES
     * @return Utilisateur L'utilisateur correspondant (sans son adresse)
     */
    public function hydrate(array $ligne): Utilisateur
    {
        $utilisateur = new Utilisateur();
        $utilisateur->setId((int) $ligne['idUtilisateur']);
        $utilisateur->setRole($ligne['role']);
        $utilisateur->setPrenom($ligne['prenom']);
        $utilisateur->setNom($ligne['nom']);
        $utilisateur->setDateNaissance(new DateTime($ligne['dateNaissance']));
        $utilisateur->setEmail($ligne['email']);
        $utilisateur->setMotDePasse($ligne['mdp']);
        return $utilisateur;
    }

    /**
     * @brief Enregistre un nouvel utilisateur et son adresse, en une seule transaction.
     * @details L'adresse est insérée en premier : son identifiant (lastInsertId) sert de clé
     *          étrangère à l'utilisateur. Le rôle n'est pas inséré, la base applique sa valeur
     *          par défaut ('citoyen') : un visiteur ne peut donc pas choisir son rôle.
     *          En cas d'erreur, rollBack() annule aussi l'adresse (pas d'adresse orpheline).
     *          Après l'enregistrement, les identifiants créés sont reportés dans les objets.
     * @param Utilisateur $utilisateur Utilisateur avec son adresse et son mot de passe déjà haché
     * @return void
     * @throws PDOException Si une des deux insertions échoue (rien n'est enregistré)
     */
    public function enregistrerUtilisateur(Utilisateur $utilisateur): void
    {
        $prefixe = Config::get('database')['prefixe'];
        $adresse = $utilisateur->getAdresse();

        try {
            $this->pdo->beginTransaction();

            $sql = "INSERT INTO " . $prefixe . "adresse (numeroRue, libelleRue, complementAdresse, codePostal, ville)
                VALUES (:numeroRue, :libelleRue, :complementAdresse, :codePostal, :ville)";
            $pdoStatement = $this->pdo->prepare($sql);
            $pdoStatement->execute([
                ':numeroRue' => $adresse->getNumeroRue(),
                ':libelleRue' => $adresse->getLibelleRue(),
                ':complementAdresse' => $adresse->getComplementAdresse(),
                ':codePostal' => $adresse->getCodePostal(),
                ':ville' => $adresse->getVille()
            ]);
            $idAdresse = (int) $this->pdo->lastInsertId();

            $sql = "INSERT INTO " . $prefixe . "utilisateur (prenom, nom, dateNaissance, email, mdp, idAdresse)
                VALUES (:prenom, :nom, :dateNaissance, :email, :mdp, :idAdresse)";
            $pdoStatement = $this->pdo->prepare($sql);
            $pdoStatement->execute([
                ':prenom' => $utilisateur->getPrenom(),
                ':nom' => $utilisateur->getNom(),
                ':dateNaissance' => $utilisateur->getDateNaissance()->format('Y-m-d'),
                ':email' => $utilisateur->getEmail(),
                ':mdp' => $utilisateur->getMotDePasse(),
                ':idAdresse' => $idAdresse
            ]);
            $idUtilisateur = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();

            $adresse->setIdAdresse($idAdresse);
            $utilisateur->setId($idUtilisateur);
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}