<?php

/**
 * @brief Accès à la table up_categorie (DAO) : lecture des catégories.
 * @details Toutes les requêtes sont préparées. Le préfixe des tables vient de la configuration
 *          (database.prefixe).
 */
class CategorieDao
{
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
     * @brief Donne toutes les catégories, dans l'ordre de leur identifiant (celui de la maquette).
     * @details Sert au filtre des catégories : il les affiche toutes, même celles sans problème.
     * @return array Liste d'objets Categorie
     */
    public function findAll(): array
    {
        $sql = "SELECT idCategorie, libelle FROM " . Config::get('database')['prefixe'] . "categorie ORDER BY idCategorie";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);

        $categories = [];
        foreach ($pdoStatement->fetchAll() as $ligne) {
            $categories[] = $this->hydrate($ligne);
        }
        return $categories;
    }

    /**
     * @brief Construit un objet Categorie à partir d'une ligne de résultat SQL.
     * @param array $ligne Ligne associative (FETCH_ASSOC) avec idCategorie et libelle
     * @return Categorie La catégorie correspondante
     */
    public function hydrate(array $ligne): Categorie
    {
        return new Categorie((int) $ligne['idCategorie'], $ligne['libelle']);
    }
}
