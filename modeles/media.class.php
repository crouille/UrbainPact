<?php

class Media
{
    private ?int $idMedia;
    private ?string $url;
    private ?bool $type;

    public function __construct(?int $id = null, ?string $u = null, ?bool $t = null)
    {
        $this->setIdMedia($id);
        $this->setUrl($u);
        $this->setType($t);
    }

    public function getIdMedia(): ?int
    {
        return $this->idMedia;
    }

    public function setIdMedia(?int $idMedia): void
    {
        $this->idMedia = $idMedia;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): void
    {
        $this->url = $url;
    }

    public function getType(): ?bool
    {
        return $this->type;
    }

    public function setType(?bool $type): void
    {
        $this->type = $type;
    }
}
