<?php

class Adresse 
{
    private ?int $idadresse;
    private ?int $numerorue;
    private ?string $libellerue;
    private ?string $complementadresse;
    private ?int $codepostal;
    private ?string $ville;

    public function __construct(?int $id = null, ?int $n = null, ?string $l = null, ?string $c = null, ?int $cd = null, ?string $v = null)
    {
        $this->setIdadresse($id);
        $this->setNumerorue($n);
        $this->setLibellerue($l);
        $this->setComplementadresse($c);
        $this->setCodepostal($cd);
        $this->setVille($v);                
    }

    public function getIdadresse(): ?int
    {
        return $this->idadresse;
    }

    public function setIdadresse(?int $idadresse): void
    {
        $this->idadresse = $idadresse;
    }

    public function getNumerorue(): ?int
    {
        return $this->numerorue;
    }

    public function setNumerorue(?int $numerorue): void
    {
        $this->numerorue = $numerorue;
    }

    public function getLibellerue(): ?string
    {
        return $this->libellerue;
    }

    public function setLibellerue(?string $libellerue): void
    {
        $this->libellerue = $libellerue;       
    }

    public function getComplementadresse(): ?string
    {
        return $this->complementadresse;
    }

    public function setComplementadresse(?string $complementadresse): void
    {
        $this->complementadresse = $complementadresse;       
    }

    public function getCodepostal(): ?int
    {
        return $this->codepostal;
    }

    public function setCodepostal(?int $codepostal): void
    {
        $this->codepostal = $codepostal;        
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