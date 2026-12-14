<?php

class Coordonnees
{
    private ?int $idcoordonnees;
    private ?float $latitude;
    private ?float $longitude;

    public function __construct(?int $id = null, ?float $la = null, ?float $lo = null)
    {
        $this->setIdcoordonnees($id);
        $this->setLatitude($la);
        $this->setLongitude($lo);
    }

    public function getIdcoordonnees(): ?int
    {
        return $this->idcoordonnees;
    }

    public function setIdcoordonnees(?int $idcoordonnees): void
    {
        $this->idcoordonnees = $idcoordonnees;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function setLatitude(?float $latitude): void
    {
        $this->latitude = $latitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): void
    {
        $this->longitude = $longitude;
    }
}