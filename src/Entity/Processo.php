<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ProcessoRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProcessoRepository::class)]
#[ORM\Table(name: 'processo')]
class Processo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id')]
    private ?int $id = null;

    #[ORM\Column(name: 'numero_processo', length: 30, unique: true)]
    private string $numeroProcesso;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'cod_classe', referencedColumnName: 'cod_classe', nullable: false)]
    private Classe $classe;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'cod_assunto', referencedColumnName: 'cod_assunto', nullable: false)]
    private Assunto $assunto;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'cod_sit', referencedColumnName: 'cod_sit', nullable: false)]
    private Situacao $situacao;

    #[ORM\Column(name: 'data_distribuicao', type: 'date_immutable')]
    private DateTimeImmutable $dataDistribuicao;

    #[ORM\Column(name: 'data_ultima_mov', type: 'datetime_immutable')]
    private DateTimeImmutable $dataUltimaMov;

    #[ORM\Column(name: 'descricao', type: 'text')]
    private string $descricao;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumeroProcesso(): string
    {
        return $this->numeroProcesso;
    }

    public function setNumeroProcesso(string $numeroProcesso): static
    {
        $this->numeroProcesso = $numeroProcesso;

        return $this;
    }

    public function getClasse(): Classe
    {
        return $this->classe;
    }

    public function setClasse(Classe $classe): static
    {
        $this->classe = $classe;

        return $this;
    }

    public function getAssunto(): Assunto
    {
        return $this->assunto;
    }

    public function setAssunto(Assunto $assunto): static
    {
        $this->assunto = $assunto;

        return $this;
    }

    public function getSituacao(): Situacao
    {
        return $this->situacao;
    }

    public function setSituacao(Situacao $situacao): static
    {
        $this->situacao = $situacao;

        return $this;
    }

    public function getDataDistribuicao(): DateTimeImmutable
    {
        return $this->dataDistribuicao;
    }

    public function setDataDistribuicao(DateTimeImmutable $dataDistribuicao): static
    {
        $this->dataDistribuicao = $dataDistribuicao;

        return $this;
    }

    public function getDataUltimaMov(): DateTimeImmutable
    {
        return $this->dataUltimaMov;
    }

    public function setDataUltimaMov(DateTimeImmutable $dataUltimaMov): static
    {
        $this->dataUltimaMov = $dataUltimaMov;

        return $this;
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
        return $this->numeroProcesso;
    }
}