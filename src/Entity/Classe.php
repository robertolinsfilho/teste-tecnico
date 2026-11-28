<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'classe')]
class Classe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'cod_classe')]
    private ?int $codClasse = null;
    #[ORM\Column(name: 'descricao', length: 100)]
    private string $descricao;
    public function getCodClasse(): ?int
    {
        return $this->codClasse;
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

