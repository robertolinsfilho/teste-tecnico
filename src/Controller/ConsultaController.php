<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ProcessoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ConsultaController extends AbstractController
{
    private const SITUACOES = ['todas', 'Em andamento', 'Aguardando ato', 'Baixado'];
    private const ORDENACOES = ['ultima', 'numero'];
    private const POR_PAGINA = 10;

    public function __construct(private readonly ProcessoRepository $processos)
    {
    }

    #[Route('/', name: 'inicio', methods: ['GET'])]
    #[Route('/consulta', name: 'consulta', methods: ['GET'])]
    public function index(Request $request): Response
    {
        return $this->render('consulta/index.html.twig', [
            ...$this->lista($request),
            'situacoes' => self::SITUACOES,
            'resumo' => $this->processos->resumir(),
        ]);
    }

    #[Route('/consulta/resultados', name: 'consulta_resultados', methods: ['GET'])]
    public function resultados(Request $request): Response
    {
        return $this->render('consulta/_resultados.html.twig', $this->lista($request));
    }

    #[Route('/consulta/{id}', name: 'consulta_detalhe', requirements: ['id' => '\d+'], methods: ['GET'])]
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
     * @return array{numero: string, parte: string, situacao: string, ordenar: string, favoritos: bool, processos: list<array<string, mixed>>, total: int, pagina: int, paginas: int, inicio: int, fim: int}
     */
    private function lista(Request $request): array
    {
        $situacao = $request->query->getString('situacao', 'todas');
        $ordenar = $request->query->getString('ordenar', 'ultima');

        if (!in_array($situacao, self::SITUACOES, true)) {
            $situacao = 'todas';
        }

        if (!in_array($ordenar, self::ORDENACOES, true)) {
            $ordenar = 'ultima';
        }

        $numero = trim($request->query->getString('numero'));
        $parte = trim($request->query->getString('parte'));
        $favoritos = $request->query->getBoolean('favoritos');
        $todos = $this->processos->buscar($numero, $parte, $situacao, $ordenar);
        $total = count($todos);
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina = min(max(1, $request->query->getInt('pagina', 1)), $paginas);

        if ($favoritos || $total === 0) {
            $visiveis = $todos;
            $inicio = $total === 0 ? 0 : 1;
            $fim = $total;
            $pagina = 1;
            $paginas = 1;
        } else {
            $inicioIndice = ($pagina - 1) * self::POR_PAGINA;
            $visiveis = array_values(array_slice($todos, $inicioIndice, self::POR_PAGINA));
            $inicio = $inicioIndice + 1;
            $fim = min($inicioIndice + self::POR_PAGINA, $total);
        }

        return [
            'numero' => $numero,
            'parte' => $parte,
            'situacao' => $situacao,
            'ordenar' => $ordenar,
            'favoritos' => $favoritos,
            'processos' => $visiveis,
            'total' => $total,
            'pagina' => $pagina,
            'paginas' => $paginas,
            'inicio' => $inicio,
            'fim' => $fim,
        ];
    }
}