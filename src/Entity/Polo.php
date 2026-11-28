<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'polo')]
class Polo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'cod_polo')]
    private ?int $codPolo = null;

    #[ORM\Column(name: 'descricao', length: 50)]
    private string $descricao;

    public function getCodPolo(): ?int
    {
        return $this->codPolo;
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