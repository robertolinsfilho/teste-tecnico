<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ProcessoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/consulta')]
class ConsultaController extends AbstractController
{
    private const SITUACOES = ['todas', 'Em andamento', 'Aguardando ato', 'Baixado'];

    public function __construct(private readonly ProcessoRepository $processos)
    {
    }

    #[Route('', name: 'consulta', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $filtros = $this->filtros($request);

        return $this->render('consulta/index.html.twig', [
            'termo' => $filtros['termo'],
            'situacao' => $filtros['situacao'],
            'situacoes' => self::SITUACOES,
            'processos' => $this->processos->buscar($filtros['termo'], $filtros['situacao']),
            'resumo' => $this->processos->resumir(),
        ]);
    }

    #[Route('/resultados', name: 'consulta_resultados', methods: ['GET'])]
    public function resultados(Request $request): Response
    {
        $filtros = $this->filtros($request);

        return $this->render('consulta/_resultados.html.twig', [
            'termo' => $filtros['termo'],
            'situacao' => $filtros['situacao'],
            'processos' => $this->processos->buscar($filtros['termo'], $filtros['situacao']),
        ]);
    }

    #[Route('/{id}', name: 'consulta_detalhe', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function detalhe(int $id): Response
    {
        $processo = $this->processos->detalhar($id);

        if ($processo === null) {
            throw $this->createNotFoundException('Processo não encontrado.');
        }

        return $this->render('consulta/_detalhe.html.twig', [
            'processo' => $processo,
        ]);
    }

    /**
     * @return array{termo: string, situacao: string}
     */
    private function filtros(Request $request): array
    {
        $situacao = $request->query->getString('situacao', 'todas');

        if (!in_array($situacao, self::SITUACOES, true)) {
            $situacao = 'todas';
        }

        return [
            'termo' => trim($request->query->getString('termo')),
            'situacao' => $situacao,
        ];
    }
}