<?php

class UtilisateurDao
{
    private const COLONNES = "idUtilisateur, role, prenom, nom, dateNaissance, email, mdp";

    private ?PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo;
    }

    public function getPdo(): ?PDO
    {
        return $this->pdo;
    }

    public function setPdo(?PDO $pdo): void
    {
        $this->pdo = $pdo;
    }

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

    public function findByEmail(string $email): ?Utilisateur
    {
        $sql = "SELECT " . self::COLONNES . " FROM " . Config::get('database')['prefixe'] . "utilisateur WHERE email = :email";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute(['email' => $email]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $ligne = $pdoStatement->fetch();
        return $ligne === false ? null : $this->hydrate($ligne);
    }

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