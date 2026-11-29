<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'movimentacao')]
#[ORM\Index(name: 'idx_movimentacao_processo_data', columns: ['processo_id', 'data_movimentacao'])]
class Movimentacao
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id')]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'processo_id', referencedColumnName: 'id', nullable: false)]
    private Processo $processo;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'cod_tipo_mov', referencedColumnName: 'cod_tipo_mov', nullable: false)]
    private TipoMovimento $tipoMovimento;

    #[ORM\Column(name: 'data_movimentacao', type: 'datetime_immutable')]
    private DateTimeImmutable $dataMovimentacao;

    #[ORM\Column(name: 'descricao', type: 'text')]
    private string $descricao;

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

    public function getTipoMovimento(): TipoMovimento
    {
        return $this->tipoMovimento;
    }

    public function setTipoMovimento(TipoMovimento $tipoMovimento): static
    {
        $this->tipoMovimento = $tipoMovimento;

        return $this;
    }

    public function getDataMovimentacao(): DateTimeImmutable
    {
        return $this->dataMovimentacao;
    }

    public function setDataMovimentacao(DateTimeImmutable $dataMovimentacao): static
    {
        $this->dataMovimentacao = $dataMovimentacao;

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
        return $this->tipoMovimento.' - '.$this->dataMovimentacao->format('d/m/Y H:i');
    }
}
