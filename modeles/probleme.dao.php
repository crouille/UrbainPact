<?php

class ProblemeDAO
{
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

    public function findAll(): ?array
    {
        $prefixe = Config::get('database')['prefixe'];
        $sql = "SELECT P.*,
        COUNT(CASE WHEN V.type = 1 THEN 1 END) as upvotes,
        COUNT(CASE WHEN V.type = 0 THEN 1 END) as downvotes
        FROM " . $prefixe . "probleme P
        LEFT JOIN " . $prefixe . "voter V ON P.idprobleme = V.idprobleme
        GROUP BY P.*
        ORDER BY P.dateHeure DESC, upvotes DESC, P.idprobleme";
        $pdoStatement = $this->getPdo()->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tab = $pdoStatement->fetchAll();
        $problemes = $this->hydrateAll($tab);
        return $problemes;
    }

    public function findAllWithDetail(): ?array
    {
        $prefixe = Config::get('database')['prefixe'];
        $sql = "SELECT P.idprobleme, P.titre, P.description, P.dateHeure, P.type, P.etat,
        COUNT(CASE WHEN V.type = 1 THEN 1 END) as upvotes,
        COUNT(CASE WHEN V.type = 0 THEN 1 END) as downvotes, 
        C.idcategorie as categorie_id, C.libelle as categorie_libelle,
        M.idmedia as media_id, M.url as media_url, M.type as media_type,
        CR.idcoordonnees as coordonnees_id, CR.latitude as coordonnees_latitude, CR.longitude as coordonnees_longitude,
        A.idadresse as adresse_id, A.numerorue as adresse_numerorue, A.libellerue as adresse_libellerue, A.complementadresse as adresse_complement, A.codepostal as adresse_codepostal, A.ville as adresse_ville
        FROM " . $prefixe . "probleme P
        LEFT JOIN " . $prefixe . "voter V ON P.idprobleme = V.idprobleme
        LEFT JOIN " . $prefixe . "rattacher R ON P.idprobleme = R.idprobleme
        LEFT JOIN " . $prefixe . "categorie C ON R.idcategorie = C.idcategorie
        LEFT JOIN " . $prefixe . "media M ON P.idprobleme = M.idprobleme
        INNER JOIN " . $prefixe . "coordonnees CR ON CR.idcoordonnees = P.idcoordonnees
        LEFT JOIN " . $prefixe . "adresse A ON A.idadresse = CR.idadresse
        GROUP BY P.idprobleme, P.titre, P.description, P.dateHeure, P.type, P.etat,
        C.idcategorie, C.libelle,
        M.idmedia, M.url, M.type,
        CR.idcoordonnees, CR.latitude, CR.longitude,
        A.idadresse, A.numerorue, A.libellerue, A.complementadresse, A.codepostal, A.ville
        ORDER BY P.dateHeure DESC, upvotes DESC, P.idprobleme";
        $pdoStatement = $this->getPdo()->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tab = $pdoStatement->fetchAll();
        $problemes = $this->hydrateAll($tab);
        return $problemes;
    }

    
    public function findByTypeWithDetail(bool $type): ?array
    {
        $prefixe = Config::get('database')['prefixe'];
        $sql = "SELECT P.idprobleme, P.titre, P.description, P.dateHeure, P.type, P.etat,
        COUNT(CASE WHEN V.type = 1 THEN 1 END) as upvotes,
        COUNT(CASE WHEN V.type = 0 THEN 1 END) as downvotes, 
        C.idcategorie as categorie_id, C.libelle as categorie_libelle,
        M.idmedia as media_id, M.url as media_url, M.type as media_type,
        CR.idcoordonnees as coordonnees_id, CR.latitude as coordonnees_latitude, CR.longitude as coordonnees_longitude,
        A.idadresse as adresse_id, A.numerorue as adresse_numerorue, A.libellerue as adresse_libellerue, A.complementadresse as adresse_complement, A.codepostal as adresse_codepostal, A.ville as adresse_ville
        FROM " . $prefixe . "probleme P
        LEFT JOIN " . $prefixe . "voter V ON P.idprobleme = V.idprobleme
        LEFT JOIN " . $prefixe . "rattacher R ON P.idprobleme = R.idprobleme
        LEFT JOIN " . $prefixe . "categorie C ON R.idcategorie = C.idcategorie
        LEFT JOIN " . $prefixe . "media M ON P.idprobleme = M.idprobleme
        INNER JOIN " . $prefixe . "coordonnees CR ON CR.idcoordonnees = P.idcoordonnees
        LEFT JOIN " . $prefixe . "adresse A ON A.idadresse = CR.idadresse
        WHERE P.type = :type
        GROUP BY P.idprobleme, P.titre, P.description, P.dateHeure, P.type, P.etat,
        C.idcategorie, C.libelle,
        M.idmedia, M.url, M.type,
        CR.idcoordonnees, CR.latitude, CR.longitude,
        A.idadresse, A.numerorue, A.libellerue, A.complementadresse, A.codepostal, A.ville
        ORDER BY P.dateHeure DESC, upvotes DESC, P.idprobleme";
        $pdoStatement = $this->getPdo()->prepare($sql);
        $pdoStatement->execute(array(':type' => $type ? 1 : 0));
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tab = $pdoStatement->fetchAll();
        $problemes = $this->hydrateAll($tab);
        return $problemes;
    }

    public function hydrate(?array $tab): ?Probleme
    {
        $probleme = new Probleme(
            $tab[0]['idprobleme'],
            $tab[0]['titre'],
            $tab[0]['description'],
            new DateTime($tab[0]['dateHeure']),
            $tab[0]['type'],
            $tab[0]['etat'],
            $tab[0]['upvotes'],
            $tab[0]['downvotes']
        );

        if (isset($tab[0]['coordonnees_id'])) {
            $coordonnees = new Coordonnees($tab[0]['coordonnees_id'], $tab[0]['coordonnees_latitude'], $tab[0]['coordonnees_longitude']);
            $probleme->setCoordonnees($coordonnees);
        }

        if (isset($tab[0]['adresse_id'])) {
            $adresse = new Adresse(
                $tab[0]['adresse_id'],
                $tab[0]['adresse_numerorue'],
                $tab[0]['adresse_libellerue'],
                $tab[0]['adresse_complement'],
                $tab[0]['adresse_codepostal'],
                $tab[0]['adresse_ville']
            );
            $probleme->setAdresse($adresse);
        }

        $categories = [];
        $medias = [];

        foreach ($tab as $tabAssoc) {
            if (isset($tabAssoc['categorie_id'])) {
                $categories[$tabAssoc['categorie_id']] = new Categorie($tabAssoc['categorie_id'], $tabAssoc['categorie_libelle']);
            }
            if (isset($tabAssoc['media_id'])) {
                $medias[$tabAssoc['media_id']] = new Media($tabAssoc['media_id'], $tabAssoc['media_url'], $tabAssoc['media_type']);
            }
        }

        $probleme->setCategories(array_values($categories));
        $probleme->setMedias(array_values($medias));
        /* if(isset($tab[0]['createur_id'])){
            // j'utilise juste les attributs qui seront utiles
            $createur = new Utilisateur($tab[0]['createur_id'], $tab[0]['createur_role'], $tab[0]['createur_nom'], $tab[0]['createur_prenom'], $tab[0]['createur_mail']);
            $probleme->setCreateur($createur);
        } */
        return $probleme;
    }

    public function hydrateAll(?array $tabs): ?array
    {
        $probleme = [];
        $problemes = [];
        foreach ($tabs as $key => $tab) {
            $probleme[] = $tab;
            if (!isset($tabs[$key + 1]) || $tab['idprobleme'] != $tabs[$key + 1]['idprobleme']) {
                $problemes[] = $this->hydrate($probleme);
                $probleme = [];
            }
        }
        return $problemes;
    }

    public function enregistrerProbleme(?Probleme $probleme): void
    {
        $prefixe = Config::get('database')['prefixe'];
        $coordonnees = $probleme->getCoordonnees();
        $adresse = $probleme->getAdresse();
        $categories = $probleme->getCategories();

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


            $sql="INSERT INTO " . $prefixe . "coordonnees (latitude, longitude, idAdresse)
                VALUES (:latitude, :longitude, :idAdresse)";
            $pdoStatement = $this->pdo->prepare($sql);
            $pdoStatement->execute([
                ':latitude' => $coordonnees->getLatitude(),
                ':longitude' => $coordonnees->getLongitude(),
                ':idAdresse' => $idAdresse
            ]);
            $idCoordonnees = (int) $this->pdo->lastInsertId();

            $sql="INSERT INTO " . $prefixe . "probleme (type, titre, dateHeure, etat, description, idCoordonnees)
                VALUES (:type, :titre, :dateHeure, :etat, :description, :idCoordonnees)";
            $pdoStatement = $this->pdo->prepare($sql);
            $pdoStatement->execute([
                ':type' => $probleme->getType(),
                ':titre' => $probleme->getTitre(),
                ':dateHeure' => $probleme->getDateHeure()->format('Y-m-d H:i:s'),
                ':etat' => $probleme->getEtat(),
                ':description' => $probleme->getDescription(),
                ':idCoordonnees' => $idCoordonnees
            ]);
            $idProbleme = (int) $this->pdo->lastInsertId();
            
            $idCategories = [];
            $sql="SELECT idcategorie FROM " . $prefixe ."categorie WHERE libelle = :libelle";
            $pdoStatement = $this->pdo->prepare($sql);
            foreach($categories as $categorie){
                $pdoStatement->execute([':libelle' => $categorie->getLibelle()]);
                $idCategorie = $pdoStatement->fetchColumn();
                if($idCategorie !== false){
                    $idCategories[] = (int) $idCategorie;
                }
            }
            
            var_dump($idCategories);

            $sql="INSERT INTO " . $prefixe . "rattacher (idProbleme, idCategorie)
                  VALUES (:idprobleme, :idcategorie)";
            $pdoStatement = $this->pdo->prepare($sql);
            for($i = 0; $i < count($idCategories); $i++){
                $pdoStatement->execute([
                    ':idprobleme' => $idProbleme,
                    ':idcategorie' => $idCategories[$i]
                ]);
            }

            $this->pdo->commit();

            $adresse->setIdAdresse($idAdresse);
            $coordonnees->setIdCoordonnees($idCoordonnees);
            $probleme->setIdProbleme($idProbleme);
        } catch(PDOException $e){
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
