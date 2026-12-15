<?php

class Categorie
{
    private ?int $idCategorie;
    private ?string $libelle;

    public function __construct(?int $id = null, ?string $l = null)
    {
        $this->setIdCategorie($id);
        $this->setLibelle($l);
    }

    public function getIdCategorie(): ?int
    {
        return $this->idCategorie;
    }

    public function setIdCategorie(?int $idCategorie): void
    {
        $this->idCategorie = $idCategorie;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(?string $libelle): void
    {
        $this->libelle = $libelle;
    }
}
