<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Assunto;
use App\Entity\Classe;
use App\Entity\Polo;
use App\Entity\Situacao;
use App\Entity\TipoMovimento;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:carregar-dominios',
    description: 'Insere situações, classes, assuntos, polos e tipos de movimentação fictícios.',
)]
class CarregarDominiosCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->entityManager->getRepository(Situacao::class)->count([]) > 0) {
            $output->writeln('Domínios já carregados.');

            return Command::SUCCESS;
        }

        $this->persistir(Situacao::class, [
            'Em andamento',
            'Aguardando ato',
            'Baixado',
            'Suspenso',
        ]);
        $this->persistir(Classe::class, [
            'Ação Civil Pública',
            'Procedimento Comum Cível',
            'Mandado de Segurança',
            'Execução Fiscal',
        ]);
        $this->persistir(Assunto::class, [
            'Responsabilidade Civil',
            'Cobrança',
            'Servidor Público',
            'Improbidade Administrativa',
        ]);
        $this->persistir(Polo::class, [
            'Autor',
            'Réu',
            'Terceiro',
            'Interessado',
        ]);
        $this->persistir(TipoMovimento::class, [
            'Despacho',
            'Decisão',
            'Sentença',
            'Juntada',
            'Conclusão',
        ]);

        $this->entityManager->flush();
        $output->writeln('Domínios carregados.');

        return Command::SUCCESS;
    }

    /**
     * @param class-string<Situacao|Classe|Assunto|Polo|TipoMovimento> $classe
     * @param list<string> $descricoes
     */
    private function persistir(string $classe, array $descricoes): void
    {
        foreach ($descricoes as $descricao) {
            $entidade = new $classe();
            $entidade->setDescricao($descricao);
            $this->entityManager->persist($entidade);
        }
    }
}
