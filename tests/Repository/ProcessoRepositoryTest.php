<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\Processo;
use App\Repository\ProcessoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ProcessoRepositoryTest extends KernelTestCase
{
    private ProcessoRepository $repositorio;

    protected function setUp(): void
    {
        self::bootKernel();
        $repositorio = self::getContainer()->get(EntityManagerInterface::class)->getRepository(Processo::class);
        self::assertInstanceOf(ProcessoRepository::class, $repositorio);
        $this->repositorio = $repositorio;
    }

    public function testResumoContaOsDozeProcessos(): void
    {
        $resumo = $this->repositorio->resumir();

        self::assertSame(12, $resumo['total']);
        self::assertSame(4, $resumo['porSituacao']['Em andamento']);
        self::assertSame(3, $resumo['porSituacao']['Aguardando ato']);
        self::assertSame(3, $resumo['porSituacao']['Baixado']);
        self::assertSame(2, $resumo['porSituacao']['Suspenso']);
    }

    public function testBuscaPorParteIgnoraMaiusculas(): void
    {
        self::assertCount(3, $this->repositorio->buscar(parte: 'serra azul'));
    }

    public function testFiltrosCombinadosPodemNaoEncontrarNada(): void
    {
        self::assertSame([], $this->repositorio->buscar(parte: 'Serra Azul', situacao: 'Baixado'));
    }

    public function testCuringaNaoViraBuscaDeTudo(): void
    {
        self::assertSame([], $this->repositorio->buscar('%'));
    }

    public function testOrdenaPeloNumero(): void
    {
        $lista = $this->repositorio->buscar(ordenar: 'numero');

        self::assertSame('0000001-11.2024.8.26.0001', $lista[0]['numero']);
        self::assertSame('0000012-32.2024.8.26.0001', $lista[array_key_last($lista)]['numero']);
    }

    public function testDetalheTrazMovimentacoesEmOrdemCronologica(): void
    {
        $lista = $this->repositorio->buscar('0000001-11');
        $detalhe = $this->repositorio->detalhar($lista[0]['id']);

        self::assertNotNull($detalhe);
        self::assertSame(
            ['Juntada', 'Despacho', 'Conclusão'],
            array_column($detalhe['movimentacoes'], 'tipo'),
        );
        self::assertSame('Instituto Serra Azul', $detalhe['partes'][0]['nome']);
        self::assertSame('Autor', $detalhe['partes'][0]['polo']);
    }

    public function testDetalheInexistenteRetornaNulo(): void
    {
        self::assertNull($this->repositorio->detalhar(999999));
    }
}
