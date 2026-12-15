<?php

/**
 * @brief Validation côté serveur des données d'un formulaire à partir d'un tableau de règles.
 * @details Reprise de la classe Validator de l'atelier « validation des formulaires » (version 6),
 *          avec deux ajouts : la règle 'libelle' (nom du champ affiché dans les messages)
 *          et mb_strlen() pour compter les caractères et non les octets.
 */
class Validator
{
    /** @brief Les règles de validation à vérifier, indexées par nom de champ. */
    private array $regles;
    /** @brief Les messages d'erreur produits par la dernière validation. */
    private array $messagesErreurs = [];

    /**
     * @brief Constructeur de la classe Validator qui prend en paramètre un tableau de règles de validation.
     *
     * @param array $regles Un tableau associatif définissant les règles de validation pour chaque champ.
     */
    public function __construct(array $regles)
    {
        $this->regles = $regles;
    }

    /**
     * @brief Valide les données fournies par rapport aux règles de validation définies.
     *
     * @param array $donnees Un tableau associatif des données du formulaire.
     * @return bool Retourne true si toutes les validations sont réussies, false sinon.
     */
    public function valider(array $donnees): bool
    {
        $valide = true;
        $this->messagesErreurs = []; // Réinitialisation des erreurs à chaque validation

        foreach ($this->regles as $champ => $reglesChamp)
        {
            $valeur = $donnees[$champ] ?? null;

            if (!$this->validerChamp($champ, $valeur, $reglesChamp))
            {
                $valide = false;
            }
        }

        return $valide;
    }

    /**
     * @brief Valide un champ spécifique en fonction de ses règles.
     *
     * @param string $champ Le nom du champ.
     * @param mixed $valeur La valeur du champ.
     * @param array $regles Un tableau de règles pour le champ.
     * @return bool Retourne true si toutes les validations du champ sont réussies, false sinon.
     */
    private function validerChamp(string $champ, mixed $valeur, array $regles): bool
    {
        $estValide = true;
        $nom = $regles['libelle'] ?? $champ;

        // 1. Vérification de la règle "obligatoire" avant toute autre validation.
        if (isset($regles['obligatoire']) && $regles['obligatoire'] && ($valeur === null || $valeur === ''))
        {
            $this->messagesErreurs[] = "Le champ « $nom » est obligatoire.";
            return false; // Arrêter ici si le champ est obligatoire et vide
        }

        // 2. Si le champ est vide et non obligatoire, aucune autre validation n'est nécessaire
        if (($valeur === null || $valeur === '') && (!isset($regles['obligatoire']) || !$regles['obligatoire']))
        {
            return true;
        }

        // Validation des autres règles pour les champs non vides ou obligatoires remplis.
        foreach ($regles as $regle => $parametre)
        {
            switch ($regle)
            {
                case 'type':
                    if ($parametre === 'string' && !is_string($valeur))
                    {
                        $this->messagesErreurs[] = "Le champ « $nom » doit être une chaîne de caractères.";
                        $estValide = false;
                    }
                    elseif ($parametre === 'integer' && !filter_var($valeur, FILTER_VALIDATE_INT))
                    {
                        $this->messagesErreurs[] = "Le champ « $nom » doit être un nombre entier.";
                        $estValide = false;
                    }
                    elseif ($parametre === 'numeric' && !is_numeric($valeur))
                    {
                        $this->messagesErreurs[] = "Le champ « $nom » doit être une valeur numérique.";
                        $estValide = false;
                    }
                    break;
                case 'longueur_min':
                    if (mb_strlen($valeur) < $parametre)
                    {
                        $this->messagesErreurs[] = "Le champ « $nom » doit comporter au moins $parametre caractères.";
                        $estValide = false;
                    }
                    break;
                case 'longueur_max':
                    if (mb_strlen($valeur) > $parametre)
                    {
                        $this->messagesErreurs[] = "Le champ « $nom » ne doit pas dépasser $parametre caractères.";
                        $estValide = false;
                    }
                    break;
                case 'longueur_exacte':
                    if (mb_strlen($valeur) !== $parametre)
                    {
                        $this->messagesErreurs[] = "Le champ « $nom » doit comporter exactement $parametre caractères.";
                        $estValide = false;
                    }
                    break;
                case 'format':
                    if (is_string($parametre) && !preg_match($parametre, $valeur))
                    {
                        $this->messagesErreurs[] = "Le format du champ « $nom » est invalide.";
                        $estValide = false;
                    }
                    elseif ($parametre === FILTER_VALIDATE_EMAIL && !filter_var($valeur, FILTER_VALIDATE_EMAIL))
                    {
                        $this->messagesErreurs[] = "L'adresse email est invalide.";
                        $estValide = false;
                    }
                    elseif ($parametre === FILTER_VALIDATE_URL && !filter_var($valeur, FILTER_VALIDATE_URL))
                    {
                        $this->messagesErreurs[] = "L'URL du site web est invalide.";
                        $estValide = false;
                    }
                    break;
                case 'plage_min':
                    if ($valeur < $parametre)
                    {
                        $this->messagesErreurs[] = "La valeur de « $nom » doit être au minimum $parametre.";
                        $estValide = false;
                    }
                    break;
                case 'plage_max':
                    if ($valeur > $parametre)
                    {
                        $this->messagesErreurs[] = "La valeur de « $nom » ne doit pas dépasser $parametre.";
                        $estValide = false;
                    }
                    break;
            }
        }

        return $estValide;
    }

    /**
     * @brief Retourne les messages d'erreur générés lors de la validation.
     *
     * @return array Un tableau contenant les messages d'erreur pour chaque champ non valide.
     */
    public function getMessagesErreurs(): array
    {
        return $this->messagesErreurs;
    }
}
