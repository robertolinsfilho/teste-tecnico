<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'parte')]
class Parte
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id')]
    private ?int $id = null;

    #[ORM\Column(name: 'nome', length: 200)]
    private string $nome;

    #[ORM\Column(name: 'tipo', length: 2, options: ['fixed' => true])]
    private string $tipo;

    #[ORM\Column(name: 'cpf_cnpj', length: 20)]
    private string $cpfCnpj;

    #[ORM\Column(name: 'advogado', length: 1, options: ['fixed' => true])]
    private string $advogado;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function setNome(string $nome): static
    {
        $this->nome = $nome;

        return $this;
    }

    public function getTipo(): string
    {
        return $this->tipo;
    }

    public function setTipo(string $tipo): static
    {
        $this->tipo = $tipo;

        return $this;
    }

    public function getCpfCnpj(): string
    {
        return $this->cpfCnpj;
    }

    public function setCpfCnpj(string $cpfCnpj): static
    {
        $this->cpfCnpj = $cpfCnpj;

        return $this;
    }

    public function getAdvogado(): string
    {
        return $this->advogado;
    }

    public function setAdvogado(string $advogado): static
    {
        $this->advogado = $advogado;

        return $this;
    }

    public function __toString(): string
    {
        return $this->nome;
    }
}