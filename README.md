# Consulta de processos

Uma tela para uma equipe jurídica achar processos fictícios, ver em que situação estão e abrir as movimentações. Não é um sistema judicial de verdade, e os nomes e documentos são inventados.

## O que precisa estar instalado

- PHP 8.2 ou mais novo, com pdo_pgsql, intl, mbstring e openssl
- Composer
- Docker, só para subir o PostgreSQL 16

## Como colocar para rodar

Na pasta do projeto:


composer install
docker compose up -d database
php bin/console doctrine:schema:update --force
php bin/console app:carregar-dominios
php bin/console app:carregar-processos


O banco fica em 127.0.0.1:5432. Usuário app, senha !ChangeMe!, base app. Está assim no .env.

Os dois comandos de carga podem ser rodados de novo sem medo: se os dados já existem, eles não inserem outra vez. Entram 12 processos. Cada um tem três movimentações. As situações são Em andamento, Aguardando ato, Baixado e Suspenso.

Para abrir o site:


php -S 127.0.0.1:8000 -t public public/index.php


Aí é só entrar em http://127.0.0.1:8000. A primeira tela já é a lista.

O public/index.php no fim do comando importa. Sem ele, a página abre, mas o JavaScript do Stimulus não carrega e a busca recarrega a página inteira.

## Como usar

Dá para buscar pelo número do processo, pelo nome da parte, ou pelos dois juntos. A situação filtra entre Todas, Em andamento, Aguardando ato e Baixado.

Buscar, Limpar filtros e mudar a ordem atualizam só a lista. Detalhes abre o processo num painel à direita. As movimentações aparecem da mais antiga para a mais recente. Escape ou Fechar fecha o painel.

A estrela guarda o processo como favorito nesta aba do navegador. Favoritos mostra só esses. Se fechar a aba, a marcação some.

Os cartões de cima contam o total e cada situação no banco inteiro. Filtrar a lista não muda esses números.

Para ver a lista vazia, busque a parte Serra Azul com a situação Baixado. A página avisa que não achou nada.

Para ver o erro de requisição, deixe a página aberta, pare o banco com docker compose stop database e clique em Buscar. O aviso aparece e a lista que já estava na tela continua lá. Depois volte o banco com docker compose start database.

## Como o código está organizado

O Doctrine mapeia as tabelas do modelo: classe, assunto, situação, polo, tipo de movimento, parte, processo, processo_parte e movimentação. A ligação fica do lado de quem guarda a chave estrangeira (ManyToOne). As datas são DateTimeImmutable, com os tipos date_immutable e datetime_immutable, senão o Doctrine recusa o valor na hora de gravar.

ProcessoRepository busca, abre o detalhe e monta o resumo. A busca usa LIKE e não liga para maiúscula ou minúscula. ConsultaController entrega a página, o pedaço da lista e o pedaço do detalhe.

A tela usa quatro componentes Twig, todos com parâmetros: selo, campo de filtro, cartão de indicador e item de resultado. O item de resultado é a linha da tabela no desktop e o cartão no celular.

O Stimulus, no controller consulta, troca a lista e busca o detalhe sem recarregar a página. O formulário continua em GET. Se o JavaScript falhar, a busca ainda funciona do jeito antigo, recarregando a página.

## Por que ficou assim

A carga dos dados é comando de console. Achei mais simples do que puxar um pacote de fixtures para doze registros.

Suspenso está nos dados e na conta dos indicadores. O filtro da tela só oferece as três situações que o desafio pediu, mais Todas.

O Bootstrap 5 vem de CDN. Por isso a instalação não passa pelo Node.

Os testes são PHPUnit. Roda com php bin/phpunit. Eles usam um banco à parte, app_test, para não mexer nos dados que você está vendo no site. Na primeira vez:


php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:schema:update --env=test --force --no-interaction
php bin/console app:carregar-dominios --env=test
php bin/console app:carregar-processos --env=test


## O que ficou de fora

A busca não tira acento. Lucia não acha Lúcia.

O visual segue o protótipo de perto, com as cores e a estrutura do Figma, mas não é uma cópia pixel a pixel.

O banco é criado com doctrine:schema:update. Não deixei um histórico de migrations.


