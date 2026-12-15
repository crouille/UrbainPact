<?php

class Coordonnees
{
    private ?int $idCoordonnees;
    private ?float $latitude;
    private ?float $longitude;

    public function __construct(?int $id = null, ?float $la = null, ?float $lo = null)
    {
        $this->setIdCoordonnees($id);
        $this->setLatitude($la);
        $this->setLongitude($lo);
    }

    public function getIdCoordonnees(): ?int
    {
        return $this->idCoordonnees;
    }

    public function setIdCoordonnees(?int $idCoordonnees): void
    {
        $this->idCoordonnees = $idCoordonnees;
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