<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'processo_parte')]
#[ORM\UniqueConstraint(name: 'uniq_processo_parte', columns: ['processo_id', 'parte_id'])]
class ProcessoParte
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id')]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'processo_id', referencedColumnName: 'id', nullable: false)]
    private Processo $processo;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'parte_id', referencedColumnName: 'id', nullable: false)]
    private Parte $parte;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'cod_polo', referencedColumnName: 'cod_polo', nullable: false)]
    private Polo $polo;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProcesso(): Processo
    {
        return $this->processo;
    }

    public function setProcesso(Processo $processo): static
    {
        $this->processo = $processo;

        return $this;
    }

    public function getParte(): Parte
    {
        return $this->parte;
    }

    public function setParte(Parte $parte): static
    {
        $this->parte = $parte;

        return $this;
    }

    public function getPolo(): Polo
    {
        return $this->polo;
    }

    public function setPolo(Polo $polo): static
    {
        $this->polo = $polo;

        return $this;
    }

    public function __toString(): string
    {
        return $this->parte.' ('.$this->polo.')';
    }
}