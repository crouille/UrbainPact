<?php

class EquipeDAO {

    private const COLONNES = "idEquipe, nom";
    private ?PDO $pdo;

    public function __construct(PDO $pdo = null) {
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

    public function find(int $id): ?Equipe
    {
        $sql = "SELECT ". self::COLONNES ." FROM ". Config::get('database')['prefixe'] . "equipe WHERE id = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute(['id' => $id]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $ligne = $pdoStatement->fetch();

        return $ligne === false ? null : $this->hydrate($ligne);
    }

    public function findByName(string $nom): ?Equipe
    {
        $sql = "SELECT ". self::COLONNES ." FROM ". Config::get('database')['prefixe'] . "equipe WHERE nom = :nom";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute(['nom' => $nom]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $ligne = $pdoStatement->fetch();

        return $ligne === false ? null : $this->hydrate($ligne);
    }

    public function hydrate(array $ligne) : Equipe
    {
        $equipe = new Equipe();
        $equipe->setId((int) $ligne['id']);
        $equipe->setNom((string) $ligne['nom']);

        return $equipe;
    }
}