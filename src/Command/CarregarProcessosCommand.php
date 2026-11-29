<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Assunto;
use App\Entity\Classe;
use App\Entity\Movimentacao;
use App\Entity\Parte;
use App\Entity\Polo;
use App\Entity\Processo;
use App\Entity\ProcessoParte;
use App\Entity\Situacao;
use App\Entity\TipoMovimento;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:carregar-processos',
    description: 'Insere 12 processos fictícios, com partes e movimentações.',
)]
class CarregarProcessosCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->entityManager->getRepository(Processo::class)->count([]) > 0) {
            $output->writeln('Processos já carregados.');

            return Command::SUCCESS;
        }

        if ($this->entityManager->getRepository(Situacao::class)->count([]) === 0) {
            $output->writeln('Execute app:carregar-dominios antes.');

            return Command::FAILURE;
        }

        $situacoes = $this->mapa(Situacao::class);
        $classes = $this->mapa(Classe::class);
        $assuntos = $this->mapa(Assunto::class);
        $polos = $this->mapa(Polo::class);
        $tipos = $this->mapa(TipoMovimento::class);
        $partes = $this->criarPartes();

        foreach ($this->catalogo() as $dados) {
            $ultimo = $dados['movimentos'][array_key_last($dados['movimentos'])];

            $processo = new Processo();
            $processo->setNumeroProcesso($dados['numero']);
            $processo->setClasse($classes[$dados['classe']]);
            $processo->setAssunto($assuntos[$dados['assunto']]);
            $processo->setSituacao($situacoes[$dados['situacao']]);
            $processo->setDataDistribuicao(new DateTimeImmutable($dados['distribuicao']));
            $processo->setDataUltimaMov(new DateTimeImmutable($ultimo['data']));
            $processo->setDescricao($dados['descricao']);
            $this->entityManager->persist($processo);

            foreach ($dados['partes'] as $vinculo) {
                $processoParte = new ProcessoParte();
                $processoParte->setProcesso($processo);
                $processoParte->setParte($partes[$vinculo['nome']]);
                $processoParte->setPolo($polos[$vinculo['polo']]);
                $this->entityManager->persist($processoParte);
            }

            foreach ($dados['movimentos'] as $item) {
                $movimentacao = new Movimentacao();
                $movimentacao->setProcesso($processo);
                $movimentacao->setTipoMovimento($tipos[$item['tipo']]);
                $movimentacao->setDataMovimentacao(new DateTimeImmutable($item['data']));
                $movimentacao->setDescricao($item['descricao']);
                $this->entityManager->persist($movimentacao);
            }
        }

        $this->entityManager->flush();
        $output->writeln('12 processos carregados.');

        return Command::SUCCESS;
    }

    /**
     * @return array<string, Parte>
     */
    private function criarPartes(): array
    {
        $partes = [];

        foreach ($this->catalogoPartes() as $dados) {
            $parte = new Parte();
            $parte->setNome($dados['nome']);
            $parte->setTipo($dados['tipo']);
            $parte->setCpfCnpj($dados['documento']);
            $parte->setAdvogado($dados['advogado']);
            $this->entityManager->persist($parte);
            $partes[$dados['nome']] = $parte;
        }

        return $partes;
    }

    /**
     * @param class-string<Situacao|Classe|Assunto|Polo|TipoMovimento> $classe
     * @return array<string, Situacao|Classe|Assunto|Polo|TipoMovimento>
     */
    private function mapa(string $classe): array
    {
        $mapa = [];

        foreach ($this->entityManager->getRepository($classe)->findAll() as $entidade) {
            $mapa[$entidade->getDescricao()] = $entidade;
        }

        return $mapa;
    }

    /**
     * @return list<array{nome: string, tipo: string, documento: string, advogado: string}>
     */
    private function catalogoPartes(): array
    {
        return [
            ['nome' => 'Instituto Serra Azul', 'tipo' => 'PJ', 'documento' => '11.111.111/0001-11', 'advogado' => 'N'],
            ['nome' => 'Cooperativa Horizonte', 'tipo' => 'PJ', 'documento' => '22.222.222/0001-22', 'advogado' => 'N'],
            ['nome' => 'Oficina Leste Ltda', 'tipo' => 'PJ', 'documento' => '33.333.333/0001-33', 'advogado' => 'N'],
            ['nome' => 'Associação Porto Novo', 'tipo' => 'PJ', 'documento' => '44.444.444/0001-44', 'advogado' => 'N'],
            ['nome' => 'Município de Campos Verdes', 'tipo' => 'PJ', 'documento' => '55.555.555/0001-55', 'advogado' => 'N'],
            ['nome' => 'Transportes Norte Sul Ltda', 'tipo' => 'PJ', 'documento' => '66.666.666/0001-66', 'advogado' => 'N'],
            ['nome' => 'Helena Prado', 'tipo' => 'PF', 'documento' => '111.111.111-11', 'advogado' => 'N'],
            ['nome' => 'Miguel Torres', 'tipo' => 'PF', 'documento' => '222.222.222-22', 'advogado' => 'N'],
            ['nome' => 'Lúcia Nogueira', 'tipo' => 'PF', 'documento' => '333.333.333-33', 'advogado' => 'S'],
            ['nome' => 'Paulo Esteves', 'tipo' => 'PF', 'documento' => '444.444.444-44', 'advogado' => 'S'],
        ];
    }

    /**
     * @return list<array{numero: string, classe: string, assunto: string, situacao: string, distribuicao: string, descricao: string, partes: list<array{nome: string, polo: string}>, movimentos: list<array{tipo: string, data: string, descricao: string}>}>
     */
    private function catalogo(): array
    {
        return [
            [
                'numero' => '0000001-11.2024.8.26.0001',
                'classe' => 'Ação Civil Pública',
                'assunto' => 'Responsabilidade Civil',
                'situacao' => 'Em andamento',
                'distribuicao' => '2024-02-12',
                'descricao' => 'Ação fictícia sobre dano ambiental em área urbana.',
                'partes' => [
                    ['nome' => 'Instituto Serra Azul', 'polo' => 'Autor'],
                    ['nome' => 'Oficina Leste Ltda', 'polo' => 'Réu'],
                ],
                'movimentos' => [
                    ['tipo' => 'Juntada', 'data' => '2024-02-12 09:10:00', 'descricao' => 'Petição inicial juntada aos autos.'],
                    ['tipo' => 'Despacho', 'data' => '2024-03-04 14:30:00', 'descricao' => 'Determinada a citação da parte ré.'],
                    ['tipo' => 'Conclusão', 'data' => '2024-06-18 11:05:00', 'descricao' => 'Autos conclusos para decisão.'],
                ],
            ],
            [
                'numero' => '0000002-22.2024.8.26.0001',
                'classe' => 'Procedimento Comum Cível',
                'assunto' => 'Cobrança',
                'situacao' => 'Em andamento',
                'distribuicao' => '2024-04-03',
                'descricao' => 'Cobrança fictícia de contrato de transporte.',
                'partes' => [
                    ['nome' => 'Cooperativa Horizonte', 'polo' => 'Autor'],
                    ['nome' => 'Transportes Norte Sul Ltda', 'polo' => 'Réu'],
                ],
                'movimentos' => [
                    ['tipo' => 'Juntada', 'data' => '2024-04-03 10:00:00', 'descricao' => 'Petição inicial e contrato juntados.'],
                    ['tipo' => 'Despacho', 'data' => '2024-04-22 16:15:00', 'descricao' => 'Parte ré citada para contestar.'],
                    ['tipo' => 'Decisão', 'data' => '2024-08-09 09:40:00', 'descricao' => 'Recebida a contestação. Aberta a fase de provas.'],
                ],
            ],
            [
                'numero' => '0000003-33.2023.8.26.0001',
                'classe' => 'Mandado de Segurança',
                'assunto' => 'Servidor Público',
                'situacao' => 'Em andamento',
                'distribuicao' => '2023-11-20',
                'descricao' => 'Mandado de segurança fictício contra ato administrativo.',
                'partes' => [
                    ['nome' => 'Helena Prado', 'polo' => 'Autor'],
                    ['nome' => 'Município de Campos Verdes', 'polo' => 'Réu'],
                ],
                'movimentos' => [
                    ['tipo' => 'Juntada', 'data' => '2023-11-20 08:50:00', 'descricao' => 'Petição inicial protocolada.'],
                    ['tipo' => 'Despacho', 'data' => '2023-12-02 13:20:00', 'descricao' => 'Notificada a autoridade apontada como coatora.'],
                    ['tipo' => 'Conclusão', 'data' => '2024-05-07 15:45:00', 'descricao' => 'Conclusos para sentença.'],
                ],
            ],
            [
                'numero' => '0000004-44.2024.8.26.0001',
                'classe' => 'Execução Fiscal',
                'assunto' => 'Improbidade Administrativa',
                'situacao' => 'Em andamento',
                'distribuicao' => '2024-01-08',
                'descricao' => 'Execução fictícia de valor apurado em procedimento administrativo.',
                'partes' => [
                    ['nome' => 'Município de Campos Verdes', 'polo' => 'Autor'],
                    ['nome' => 'Associação Porto Novo', 'polo' => 'Réu'],
                    ['nome' => 'Miguel Torres', 'polo' => 'Terceiro'],
                ],
                'movimentos' => [
                    ['tipo' => 'Juntada', 'data' => '2024-01-08 11:00:00', 'descricao' => 'Certidão de dívida juntada.'],
                    ['tipo' => 'Despacho', 'data' => '2024-02-15 10:25:00', 'descricao' => 'Penhora de bens determinada.'],
                    ['tipo' => 'Decisão', 'data' => '2024-07-30 17:10:00', 'descricao' => 'Embargos recebidos sem efeito suspensivo.'],
                ],
            ],
            [
                'numero' => '0000005-55.2024.8.26.0001',
                'classe' => 'Procedimento Comum Cível',
                'assunto' => 'Responsabilidade Civil',
                'situacao' => 'Aguardando ato',
                'distribuicao' => '2024-05-14',
                'descricao' => 'Reparação fictícia por falha na prestação de serviço.',
                'partes' => [
                    ['nome' => 'Lúcia Nogueira', 'polo' => 'Autor'],
                    ['nome' => 'Oficina Leste Ltda', 'polo' => 'Réu'],
                ],
                'movimentos' => [
                    ['tipo' => 'Juntada', 'data' => '2024-05-14 09:00:00', 'descricao' => 'Petição inicial juntada.'],
                    ['tipo' => 'Despacho', 'data' => '2024-06-01 14:00:00', 'descricao' => 'Designada audiência de conciliação.'],
                    ['tipo' => 'Conclusão', 'data' => '2024-09-12 16:30:00', 'descricao' => 'Aguardando ato de pauta da audiência.'],
                ],
            ],
            [
                'numero' => '0000006-66.2023.8.26.0001',
                'classe' => 'Ação Civil Pública',
                'assunto' => 'Improbidade Administrativa',
                'situacao' => 'Aguardando ato',
                'distribuicao' => '2023-08-02',
                'descricao' => 'Ação civil pública fictícia sobre irregularidade em convênio.',
                'partes' => [
                    ['nome' => 'Instituto Serra Azul', 'polo' => 'Autor'],
                    ['nome' => 'Município de Campos Verdes', 'polo' => 'Réu'],
                ],
                'movimentos' => [
                    ['tipo' => 'Juntada', 'data' => '2023-08-02 10:20:00', 'descricao' => 'Petição inicial e documentos juntados.'],
                    ['tipo' => 'Despacho', 'data' => '2023-09-18 11:35:00', 'descricao' => 'Citação da parte ré determinada.'],
                    ['tipo' => 'Decisão', 'data' => '2024-04-26 09:15:00', 'descricao' => 'Aguardando manifestação do autor sobre a contestação.'],
                ],
            ],
            [
                'numero' => '0000007-77.2024.8.26.0001',
                'classe' => 'Procedimento Comum Cível',
                'assunto' => 'Cobrança',
                'situacao' => 'Aguardando ato',
                'distribuicao' => '2024-07-01',
                'descricao' => 'Cobrança fictícia de honorários contratados.',
                'partes' => [
                    ['nome' => 'Paulo Esteves', 'polo' => 'Autor'],
                    ['nome' => 'Helena Prado', 'polo' => 'Réu'],
                ],
                'movimentos' => [
                    ['tipo' => 'Juntada', 'data' => '2024-07-01 08:40:00', 'descricao' => 'Petição inicial protocolada.'],
                    ['tipo' => 'Despacho', 'data' => '2024-07-19 15:05:00', 'descricao' => 'Citação por carta expedida.'],
                    ['tipo' => 'Conclusão', 'data' => '2024-10-03 13:50:00', 'descricao' => 'Aguardando juntada do aviso de recebimento.'],
                ],
            ],
            [
                'numero' => '0000008-88.2022.8.26.0001',
                'classe' => 'Execução Fiscal',
                'assunto' => 'Cobrança',
                'situacao' => 'Baixado',
                'distribuicao' => '2022-03-19',
                'descricao' => 'Execução fiscal fictícia encerrada por pagamento.',
                'partes' => [
                    ['nome' => 'Município de Campos Verdes', 'polo' => 'Autor'],
                    ['nome' => 'Transportes Norte Sul Ltda', 'polo' => 'Réu'],
                ],
                'movimentos' => [
                    ['tipo' => 'Juntada', 'data' => '2022-03-19 09:30:00', 'descricao' => 'Certidão de dívida ativa juntada.'],
                    ['tipo' => 'Decisão', 'data' => '2022-11-08 14:45:00', 'descricao' => 'Homologado o pagamento integral.'],
                    ['tipo' => 'Sentença', 'data' => '2023-01-20 10:00:00', 'descricao' => 'Extinta a execução. Processo baixado.'],
                ],
            ],
            [
                'numero' => '0000009-99.2021.8.26.0001',
                'classe' => 'Mandado de Segurança',
                'assunto' => 'Servidor Público',
                'situacao' => 'Baixado',
                'distribuicao' => '2021-09-10',
                'descricao' => 'Mandado de segurança fictício julgado e arquivado.',
                'partes' => [
                    ['nome' => 'Miguel Torres', 'polo' => 'Autor'],
                    ['nome' => 'Município de Campos Verdes', 'polo' => 'Réu'],
                ],
                'movimentos' => [
                    ['tipo' => 'Juntada', 'data' => '2021-09-10 11:15:00', 'descricao' => 'Petição inicial autuada.'],
                    ['tipo' => 'Despacho', 'data' => '2021-10-04 16:00:00', 'descricao' => 'Informações da autoridade solicitadas.'],
                    ['tipo' => 'Sentença', 'data' => '2022-06-22 09:25:00', 'descricao' => 'Segurança denegada. Processo baixado.'],
                ],
            ],
            [
                'numero' => '0000010-10.2023.8.26.0001',
                'classe' => 'Procedimento Comum Cível',
                'assunto' => 'Responsabilidade Civil',
                'situacao' => 'Baixado',
                'distribuicao' => '2023-01-25',
                'descricao' => 'Ação fictícia de indenização encerrada por acordo.',
                'partes' => [
                    ['nome' => 'Associação Porto Novo', 'polo' => 'Autor'],
                    ['nome' => 'Cooperativa Horizonte', 'polo' => 'Réu'],
                ],
                'movimentos' => [
                    ['tipo' => 'Juntada', 'data' => '2023-01-25 10:10:00', 'descricao' => 'Petição inicial juntada.'],
                    ['tipo' => 'Decisão', 'data' => '2023-05-16 13:40:00', 'descricao' => 'Homologado o acordo entre as partes.'],
                    ['tipo' => 'Sentença', 'data' => '2023-05-16 13:55:00', 'descricao' => 'Extinto o processo com resolução de mérito.'],
                ],
            ],
            [
                'numero' => '0000011-21.2024.8.26.0001',
                'classe' => 'Ação Civil Pública',
                'assunto' => 'Servidor Público',
                'situacao' => 'Suspenso',
                'distribuicao' => '2024-08-09',
                'descricao' => 'Ação fictícia suspensa por prejudicialidade externa.',
                'partes' => [
                    ['nome' => 'Instituto Serra Azul', 'polo' => 'Autor'],
                    ['nome' => 'Município de Campos Verdes', 'polo' => 'Réu'],
                    ['nome' => 'Lúcia Nogueira', 'polo' => 'Interessado'],
                ],
                'movimentos' => [
                    ['tipo' => 'Juntada', 'data' => '2024-08-09 09:05:00', 'descricao' => 'Petição inicial juntada.'],
                    ['tipo' => 'Despacho', 'data' => '2024-08-28 11:20:00', 'descricao' => 'Partes intimadas a se manifestar.'],
                    ['tipo' => 'Decisão', 'data' => '2024-10-15 17:00:00', 'descricao' => 'Processo suspenso até o julgamento do recurso conexo.'],
                ],
            ],
            [
                'numero' => '0000012-32.2024.8.26.0001',
                'classe' => 'Execução Fiscal',
                'assunto' => 'Improbidade Administrativa',
                'situacao' => 'Suspenso',
                'distribuicao' => '2024-09-16',
                'descricao' => 'Execução fictícia suspensa por parcelamento em análise.',
                'partes' => [
                    ['nome' => 'Município de Campos Verdes', 'polo' => 'Autor'],
                    ['nome' => 'Oficina Leste Ltda', 'polo' => 'Réu'],
                ],
                'movimentos' => [
                    ['tipo' => 'Juntada', 'data' => '2024-09-16 08:30:00', 'descricao' => 'Petição inicial da execução juntada.'],
                    ['tipo' => 'Despacho', 'data' => '2024-09-30 14:10:00', 'descricao' => 'Intimada a parte executada.'],
                    ['tipo' => 'Decisão', 'data' => '2024-11-05 10:45:00', 'descricao' => 'Suspensa a execução enquanto se analisa o parcelamento.'],
                ],
            ],
        ];
    }
}