<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'tipo_movimento')]
class TipoMovimento
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'cod_tipo_mov')]
    private ?int $codTipoMov = null;

    #[ORM\Column(name: 'descricao', length: 200)]
    private string $descricao;

    public function getCodTipoMov(): ?int
    {
        return $this->codTipoMov;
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
