<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'situacao')]
class Situacao
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'cod_sit')]
    private ?int $codSit = null;

    #[ORM\Column(name: 'descricao', length: 50)]
    private string $descricao;

    public function getCodSit(): ?int
    {
        return $this->codSit;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }

    public function setDescricao(string $descricao): static
    {
        $this->descricao = $descricao;

        return $this;
    }

    public function __toString(): string
    {
        return $this->descricao;
    }
}
