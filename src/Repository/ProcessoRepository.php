<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Movimentacao;
use App\Entity\Processo;
use App\Entity\ProcessoParte;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Processo>
 */
class ProcessoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Processo::class);
    }

    /**
     * @return list<array{id: int, numero: string, partes: string, classe: string, situacao: string, ultimaMovimentacao: string, ultimaData: string}>
     */
    public function buscar(string $numero = '', string $parte = '', string $situacao = '', string $ordenar = 'ultima'): array
    {
        $ids = $this->idsFiltrados($numero, $parte, $situacao);

        if ($ids === []) {
            return [];
        }

        $processos = $this->createQueryBuilder('processo')
            ->addSelect('classe', 'situacao')
            ->innerJoin('processo.classe', 'classe')
            ->innerJoin('processo.situacao', 'situacao')
            ->where('processo.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy($ordenar === 'numero' ? 'processo.numeroProcesso' : 'processo.dataUltimaMov', $ordenar === 'numero' ? 'ASC' : 'DESC')
            ->getQuery()
            ->getResult();

        $vinculos = $this->vinculosPorProcesso($ids);
        $ultimas = $this->ultimasMovimentacoes($ids);
        $resultado = [];

        foreach ($processos as $processo) {
            $id = $processo->getId();
            $nomes = array_map(
                fn (ProcessoParte $vinculo): string => $vinculo->getParte()->getNome(),
                $vinculos[$id] ?? [],
            );

            $resultado[] = [
                'id' => $id,
                'numero' => $processo->getNumeroProcesso(),
                'partes' => implode(', ', $nomes),
                'classe' => $processo->getClasse()->getDescricao(),
                'situacao' => $processo->getSituacao()->getDescricao(),
                'ultimaMovimentacao' => $ultimas[$id]['tipo'] ?? '',
                'ultimaData' => $ultimas[$id]['data'] ?? '',
            ];
        }

        return $resultado;
    }

    /**
     * @return array{id: int, numero: string, classe: string, assunto: string, situacao: string, distribuicao: string, descricao: string, partes: list<array{nome: string, polo: string, tipo: string}>, movimentacoes: list<array{data: string, tipo: string, descricao: string}>}|null
     */
    public function detalhar(int $id): ?array
    {
        $processo = $this->createQueryBuilder('processo')
            ->addSelect('classe', 'assunto', 'situacao')
            ->innerJoin('processo.classe', 'classe')
            ->innerJoin('processo.assunto', 'assunto')
            ->innerJoin('processo.situacao', 'situacao')
            ->where('processo.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$processo instanceof Processo) {
            return null;
        }

        $movimentacoes = $this->getEntityManager()->createQueryBuilder()
            ->select('movimentacao', 'tipo')
            ->from(Movimentacao::class, 'movimentacao')
            ->innerJoin('movimentacao.tipoMovimento', 'tipo')
            ->where('movimentacao.processo = :processo')
            ->setParameter('processo', $processo)
            ->orderBy('movimentacao.dataMovimentacao', 'ASC')
            ->getQuery()
            ->getResult();

        return [
            'id' => $processo->getId(),
            'numero' => $processo->getNumeroProcesso(),
            'classe' => $processo->getClasse()->getDescricao(),
            'assunto' => $processo->getAssunto()->getDescricao(),
            'situacao' => $processo->getSituacao()->getDescricao(),
            'distribuicao' => $processo->getDataDistribuicao()->format('d/m/Y'),
            'descricao' => $processo->getDescricao(),
            'partes' => array_map(fn (ProcessoParte $vinculo): array => [
                'nome' => $vinculo->getParte()->getNome(),
                'polo' => $vinculo->getPolo()->getDescricao(),
                'tipo' => $vinculo->getParte()->getTipo(),
            ], $this->vinculosPorProcesso([$id])[$id] ?? []),
            'movimentacoes' => array_map(fn (Movimentacao $movimentacao): array => [
                'data' => $movimentacao->getDataMovimentacao()->format('d/m/Y H:i'),
                'tipo' => $movimentacao->getTipoMovimento()->getDescricao(),
                'descricao' => $movimentacao->getDescricao(),
            ], $movimentacoes),
        ];
    }

    /**
     * @return array{total: int, porSituacao: array<string, int>}
     */
    public function resumir(): array
    {
        $linhas = $this->createQueryBuilder('processo')
            ->select('situacao.descricao AS nome, COUNT(processo.id) AS total')
            ->innerJoin('processo.situacao', 'situacao')
            ->groupBy('situacao.descricao')
            ->orderBy('situacao.descricao', 'ASC')
            ->getQuery()
            ->getArrayResult();

        $porSituacao = [];
        $total = 0;

        foreach ($linhas as $linha) {
            $quantidade = (int) $linha['total'];
            $porSituacao[$linha['nome']] = $quantidade;
            $total += $quantidade;
        }

        return [
            'total' => $total,
            'porSituacao' => $porSituacao,
        ];
    }

    /**
     * @return list<int>
     */
    private function idsFiltrados(string $numero, string $parte, string $situacao): array
    {
        $qb = $this->createQueryBuilder('processo')
            ->select('DISTINCT processo.id')
            ->innerJoin('processo.situacao', 'situacao')
            ->leftJoin(ProcessoParte::class, 'processoParte', 'WITH', 'processoParte.processo = processo')
            ->leftJoin('processoParte.parte', 'parte');

        $numero = trim($numero);
        $parte = trim($parte);

        if ($numero !== '') {
            $qb->andWhere('LOWER(processo.numeroProcesso) LIKE :numero')
                ->setParameter('numero', '%'.$this->prepararTermo($numero).'%');
        }

        if ($parte !== '') {
            $qb->andWhere('LOWER(parte.nome) LIKE :parte')
                ->setParameter('parte', '%'.$this->prepararTermo($parte).'%');
        }

        if ($situacao !== '' && mb_strtolower($situacao) !== 'todas') {
            $qb->andWhere('LOWER(situacao.descricao) = :situacao')
                ->setParameter('situacao', mb_strtolower($situacao));
        }

        return array_map(intval(...), $qb->getQuery()->getSingleColumnResult());
    }

    /**
     * @param list<int> $ids
     * @return array<int, list<ProcessoParte>>
     */
    private function vinculosPorProcesso(array $ids): array
    {
        $vinculos = $this->getEntityManager()->createQueryBuilder()
            ->select('processoParte', 'parte', 'polo', 'processo')
            ->from(ProcessoParte::class, 'processoParte')
            ->innerJoin('processoParte.parte', 'parte')
            ->innerJoin('processoParte.polo', 'polo')
            ->innerJoin('processoParte.processo', 'processo')
            ->where('processo.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();

        $porProcesso = [];

        foreach ($vinculos as $vinculo) {
            $porProcesso[$vinculo->getProcesso()->getId()][] = $vinculo;
        }

        $ordem = ['Autor' => 1, 'Réu' => 2, 'Terceiro' => 3, 'Interessado' => 4];

        foreach ($porProcesso as $id => $lista) {
            usort($lista, function (ProcessoParte $a, ProcessoParte $b) use ($ordem): int {
                return ($ordem[$a->getPolo()->getDescricao()] ?? 9) <=> ($ordem[$b->getPolo()->getDescricao()] ?? 9);
            });
            $porProcesso[$id] = $lista;
        }

        return $porProcesso;
    }

    /**
     * @param list<int> $ids
     * @return array<int, array{tipo: string, data: string}>
     */
    private function ultimasMovimentacoes(array $ids): array
    {
        $movimentacoes = $this->getEntityManager()->createQueryBuilder()
            ->select('movimentacao', 'processo', 'tipo')
            ->from(Movimentacao::class, 'movimentacao')
            ->innerJoin('movimentacao.processo', 'processo')
            ->innerJoin('movimentacao.tipoMovimento', 'tipo')
            ->where('processo.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('movimentacao.dataMovimentacao', 'DESC')
            ->getQuery()
            ->getResult();

        $ultimas = [];

        foreach ($movimentacoes as $movimentacao) {
            $id = $movimentacao->getProcesso()->getId();

            if (isset($ultimas[$id])) {
                continue;
            }

            $ultimas[$id] = [
                'tipo' => $movimentacao->getTipoMovimento()->getDescricao(),
                'data' => $movimentacao->getDataMovimentacao()->format('d/m/Y'),
            ];
        }

        return $ultimas;
    }

    private function prepararTermo(string $termo): string
    {
        return str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            mb_strtolower($termo),
        );
    }
}