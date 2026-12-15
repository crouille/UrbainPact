<?php

class Adresse 
{
    private ?int $idAdresse;
    private ?int $numeroRue;
    private ?string $libelleRue;
    private ?string $complementAdresse;
    private ?string $codePostal;
    private ?string $ville;

    public function __construct(?int $id = null, ?int $n = null, ?string $l = null, ?string $c = null, ?string $cd = null, ?string $v = null)
    {
        $this->setIdAdresse($id);
        $this->setNumeroRue($n);
        $this->setLibelleRue($l);
        $this->setComplementAdresse($c);
        $this->setCodePostal($cd);
        $this->setVille($v);                
    }

    public function getIdAdresse(): ?int
    {
        return $this->idAdresse;
    }

    public function setIdAdresse(?int $idAdresse): void
    {
        $this->idAdresse = $idAdresse;
    }

    public function getNumeroRue(): ?int
    {
        return $this->numeroRue;
    }

    public function setNumeroRue(?int $numeroRue): void
    {
        $this->numeroRue = $numeroRue;
    }

    public function getLibelleRue(): ?string
    {
        return $this->libelleRue;
    }

    public function setLibelleRue(?string $libelleRue): void
    {
        $this->libelleRue = $libelleRue;       
    }

    public function getComplementAdresse(): ?string
    {
        return $this->complementAdresse;
    }

    public function setComplementAdresse(?string $complementAdresse): void
    {
        $this->complementAdresse = $complementAdresse;       
    }

    public function getCodePostal(): ?string
    {
        return $this->codePostal;
    }

    public function setCodePostal(?string $codePostal): void
    {
        $this->codePostal = $codePostal;        
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): void
    {
        $this->ville = $ville;        
    }
}