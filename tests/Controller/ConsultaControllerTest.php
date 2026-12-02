<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ConsultaControllerTest extends WebTestCase
{
    public function testPaginaInicialMostraAListagem(): void
    {
        $cliente = static::createClient();
        $cliente->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Consulta de processos');
        self::assertSame('12', $cliente->getCrawler()->filter('.indicador strong')->eq(0)->text());
    }

    public function testFiltroCombinadoMostraEstadoVazio(): void
    {
        $cliente = static::createClient();
        $cliente->request('GET', '/', [
            'parte' => 'Serra Azul',
            'situacao' => 'Baixado',
        ]);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#resultados', 'Nenhum processo encontrado para os filtros informados.');
    }

    public function testBuscaPorParteEncontraTresProcessos(): void
    {
        $cliente = static::createClient();
        $cliente->request('GET', '/', ['parte' => 'Serra Azul']);

        self::assertSelectorTextContains('#contagem-resultados', '3 processos');
    }

    public function testSegundaPaginaMostraORestante(): void
    {
        $cliente = static::createClient();
        $cliente->request('GET', '/', ['pagina' => 2]);

        self::assertSelectorTextContains('.paginacao', 'Mostrando 11–12 de 12');
    }

    public function testDetalheListaAsMovimentacoes(): void
    {
        $cliente = static::createClient();
        $pagina = $cliente->request('GET', '/', ['numero' => '0000001-11']);
        $id = $pagina->filter('[data-detalhe-id]')->attr('data-detalhe-id');
        $cliente->request('GET', '/consulta/'.$id);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Juntada');
        self::assertSelectorTextContains('body', 'Despacho');
        self::assertSelectorTextContains('body', 'Conclusão');
    }

    public function testDetalheInexistenteResponde404(): void
    {
        $cliente = static::createClient();
        $cliente->request('GET', '/consulta/999999');

        self::assertResponseStatusCodeSame(404);
    }
}
