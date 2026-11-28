<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'assunto')]
class Assunto
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'cod_assunto')]
    private ?int $codAssunto = null;

    #[ORM\Column(name: 'descricao', length: 200)]
    private string $descricao;

    public function getCodAssunto(): ?int
    {
        return $this->codAssunto;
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