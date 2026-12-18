# PR 2092 — atualização de parentesco e filiação

## Diferenças em relação à master

Base conferida em `origin/master` no commit `b9abf028249b9eadb9a4a338dbdeb6c092f0e275`. Para reproduzir a comparação com os arquivos de trabalho, use `git diff b9abf028 -- BD/wegia001.sql BD/wegia002.sql`. O diff bruto inclui mudanças de outros módulos e não deve ser aplicado ao banco.

| Origem na master | Ação da migração 2092 |
|---|---|
| Dois catálogos separados no 001 e duas listas de 9 e 5 descrições no 002 | Criar `parentesco` com as 17 opções do 002 da PR e incorporar as descrições adicionais encontradas na base. |
| Dependentes e familiares apontam para catálogos diferentes | Preservar as linhas e IDs, renomear as quatro colunas dos familiares e converter as referências pelas descrições. |
| Não há tabela `filiacao` | Criar a tabela vazia com PK automática, tripla única, índices e três FKs no mesmo CREATE. Se a tabela já existir, conferir os dados e adaptar as chaves quando necessário. |
| `pessoa.nome_pai` e `pessoa.nome_mae` armazenam texto | Preservar colunas e valores até a revisão manual. Após a confirmação de todos os vínculos, manter os nomes originais em `migracao_2092_pais` e remover as duas colunas de `pessoa`. Nenhuma filiação é inferida desses textos ou de vínculos familiares e de dependência. |
| `cadfuncionario` recebe 34 argumentos | Atualizar a versão conhecida para os 32 argumentos de `FuncionarioDAO`, sem os dois nomes. Criar a rotina ausente, manter a versão compatível e interromper diante de definições desconhecidas. |
| Alterações da master em sócios, renovação de carnês, verificação de códigos, rodapé e mensagens | Preservar essas estruturas e dados. Estão fora da PR. |

A migração geral preserva os catálogos antigos e os nomes dos pais. A etapa manual descrita abaixo substitui os nomes por vínculos e remove as colunas apenas ao final. Instalações novas já utilizam a estrutura definitiva.

## Antes de aplicar

O novo código usa `filiacao.id_filiacao` inclusive ao abrir o perfil do funcionário. Mantenha a aplicação e a API sem gravações durante toda a atualização e publique o código junto do esquema compatível. Novas instalações usam os scripts 001 e 002 em ordem. Nunca importe esses scripts por cima de uma base existente para atualizá-la.

Use PHP CLI com PDO MySQL e mbstring, tabelas InnoDB e uma **cópia local** configurada em `web/config.php`. O script aceita apenas localhost ou loopback. Confira o destino, inclusive eventuais túneis, e a versão do servidor. Use uma conta com acesso ao esquema, leitura de metadados, SELECT, INSERT, UPDATE, ALTER, CREATE, INDEX e REFERENCES. Execute somente uma instância. Não há integração automática com o atualizador web.

Confira `SHOW CREATE PROCEDURE cadfuncionario`, o DEFINER, o modo SQL, as permissões específicas da rotina e os clientes externos que usam a assinatura antiga. A conta precisa enxergar a definição e ter CREATE ROUTINE, ALTER ROUTINE e permissão para manter o DEFINER. A substituição usa CREATE OR REPLACE no MariaDB. No MySQL, DROP PROCEDURE e CREATE PROCEDURE são separados e podem exigir restauração dos privilégios específicos. Se a criação falhar, restaure a rotina e os privilégios a partir do backup antes de reabrir o serviço.

1. Faça backup integral do esquema e dos dados, incluindo anexos binários, rotinas, eventos e gatilhos. Guarde o backup fora do diretório web. Verifique a restauração em outra base isolada e guarde a versão correspondente do código.
2. Na raiz do projeto, rode o diagnóstico abaixo apenas quando autorizado. A opção de verificação consulta metadados, contagens, descrições e referências. Não testa DDL nem substitui um ensaio completo.
3. Confira os catálogos de origem identificados para cada vínculo e as contagens com o backup. Resolva qualquer divergência antes de aplicar. Em uma cópia de ensaio, execute a aplicação, repita o diagnóstico e confira o roteiro funcional.

```sh
php BD/migrations/2092_parentesco.php --verificar
php BD/migrations/2092_parentesco.php --aplicar
php BD/migrations/2092_parentesco.php --verificar
```

## Como os dados são tratados

- A FK de cada coluna identifica o catálogo de origem. Nomes antigos e novos de familiares são reconhecidos por coluna. Uma tabela vazia pode receber o campo de parentesco ausente. Uma tabela populada sem FK confiável, com campos concorrentes ou com `id_filiacao` indireto exige revisão manual da origem. Recupere o vínculo original de um backup confiável. Não deduza o parentesco por coincidência numérica nem por filiações eventualmente geradas pela sprint.
- O catálogo recebe os 17 tipos iniciais e os personalizados. O mapeamento usa a descrição completa em UTF-8. A collation `utf8mb4_bin` foi escolhida para MySQL e MariaDB. Distingue acentos, maiúsculas e minúsculas, inclusive Avô e Avó. Grafias com capitalização ou composição Unicode diferente permanecem distintas. É uma mudança em relação à comparação local insensível a maiúsculas. Descrições ambíguas no mesmo catálogo, vazias, com espaços externos ou acima de 128 caracteres interrompem o diagnóstico.
- Os dois mapas são conferidos antes da troca de FKs. O script preserva IDs centrais já existentes. Os novos IDs são atribuídos pelo banco. Na filiação, o índice único da tripla é criado antes da substituição da chave primária. Nenhuma filiação é deduplicada ou removida.
- Ao concluir, confira as nove FKs dos vínculos, os índices, a FK dos anexos e as contagens. A verificação compara resumos SHA-256 de IDs, titulares, pessoas e descrições dos vínculos, das triplas de filiação e dos IDs e associações de documentos. Para filiações com ID prévio, compara também esses IDs. Os arquivos binários não são regravados nem incluídos nos resumos. Confira downloads contra a cópia original.
- Os catálogos antigos permanecem disponíveis para auditoria. Qualquer remoção futura exige revisão separada. Não edite esses catálogos após a migração.

## Instituições com nomes de pais na tabela pessoa

Distribua juntos `2092_parentesco.php` e `2092_pais.php`. Execute os comandos a partir da raiz da instalação, no ambiente local validado acima. A aplicação normal não executa essas operações. Atualize também integrações que usam o construtor de `Pessoa` ou leem diretamente as colunas antigas. Audite procedures, views e triggers locais, inclusive `cadinterno` se existir. Essa rotina não é distribuída pelo 001 da master. Em instalações que a utilizem, adapte a assinatura para retirar os dois argumentos antigos antes de publicar o novo DAO.

### 1. Preparar a revisão

Conclua `--aplicar` e `--verificar` da etapa anterior. O cadastro de funcionário com 32 parâmetros já deve funcionar. As colunas de pais permanecem intactas nessa etapa. Em instalações sem essas colunas a etapa de pais termina sem alterações.

```sh
php BD/migrations/2092_parentesco.php --preparar-pais
php BD/migrations/2092_parentesco.php --verificar-pais
```

A preparação arquiva em `migracao_2092_pais` cada valor não nulo, inclusive espaços e strings vazias, identificado pelo ID do titular e pela coluna de origem. Uma nova preparação incorpora entradas novas sem sobrescrever as decisões existentes. NULL não representa um nome. Valores vazios ou contendo somente espaços comuns permanecem arquivados sem vínculo. O diagnóstico retorna código 2 enquanto houver pendências, 1 para erro e 0 quando não há pendências. Ele não cria vínculos.

Restrinja o acesso ao histórico, aos relatórios e aos backups a responsáveis autorizados. Para revisar os casos, execute no cliente SQL da mesma base, sem publicar a saída em logs ou chamados públicos.

```sql
SELECT m.id_pessoa AS titular, t.nome, t.sobrenome, m.campo, m.nome_original,
       m.id_filiado AS genitor, g.nome AS nome_confirmado, g.sobrenome AS sobrenome_confirmado,
       m.id_filiacao
FROM migracao_2092_pais m
LEFT JOIN pessoa t ON t.id_pessoa = m.id_pessoa
LEFT JOIN pessoa g ON g.id_pessoa = m.id_filiado
WHERE TRIM(m.nome_original) <> ''
ORDER BY m.id_pessoa, m.campo;
```

### 2. Confirmar cada identidade

O responsável da instituição deve conferir documentos e identificadores confiáveis, inclusive os vínculos existentes. A coincidência de nomes não comprova identidade. Se houver dúvida, mantenha a linha pendente. Se a pessoa ainda não existir, use o fluxo de cadastro autorizado da instituição após conferir os dados e possíveis duplicidades. A migração nunca cria pessoas. Não use IDs fictícios ou de outra instituição.

O primeiro ID é o da pessoa que tinha o texto em `nome_pai` ou `nome_mae`. O segundo é o ID da pessoa confirmada como pai ou mãe, na mesma tabela `pessoa`. Execute apenas o comando correspondente a cada caso, substituindo as variáveis pelos IDs conferidos.

```sh
php BD/migrations/2092_parentesco.php --mapear-pai "$ID_TITULAR" "$ID_PAI"
php BD/migrations/2092_parentesco.php --mapear-mae "$ID_TITULAR" "$ID_MAE"
php BD/migrations/2092_parentesco.php --verificar-pais
```

Cada comando de mapeamento registra somente a escolha no histórico. Antes da finalização, repita o comando com o ID correto para corrigir uma escolha. A ferramenta recusa titular como próprio genitor e pessoa inexistente. Revise a consulta anterior novamente, inclusive os casos já mapeados. A ferramenta não confirma a identidade civil. Divergências entre o texto arquivado e a origem interrompem o processo. Preserve as duas versões e investigue antes de prosseguir.

### 3. Finalizar em manutenção

Mantenha todos os escritores suspensos, inclusive tarefas agendadas e edições manuais. Faça novo backup integral com o histórico revisado e valide sua restauração. Somente após a conferência humana e o diagnóstico sem pendências, execute a etapa definitiva.

```sh
php BD/migrations/2092_parentesco.php --finalizar-pais
php BD/migrations/2092_parentesco.php --verificar
```

A finalização exige correspondência integral com a origem, cria apenas as triplas faltantes e registra o ID da filiação em cada entrada mapeada. O titular é `filiacao.id_pessoa`, o genitor é `id_filiado` e o parentesco é Pai ou Mãe. Outros vínculos ficam intactos. A transação confirma os vínculos antes do ALTER que remove as colunas. A tabela histórica permanece independente e guarda a grafia original e os IDs mesmo após uma exclusão futura. Preserve-a nos backups.

Se o ALTER falhar após o commit, as filiações podem já existir. Mantenha o sistema em manutenção, confira o histórico e os IDs com o backup e resolva a causa. A repetição reutiliza triplas existentes e recusa divergências. Após a conclusão, confira que a consulta de revisão mostra os IDs esperados, que os documentos e familiares foram preservados e que o cadastro de pessoas, funcionários e visitantes funciona. Sem colunas antigas, uma segunda finalização não cria novos vínculos.

## Recuperação

Em caso de falha ou divergência, mantenha a manutenção ativa. Registre etapa, linha e erro sem expor dados pessoais. Um rollback reverte somente a transação corrente. CREATE e ALTER podem confirmar operações anteriores, inclusive a retirada de uma FK. Não repita a aplicação às cegas. Restaure o backup integral em uma base limpa, valide as contagens e os anexos e volte à versão de código compatível. Corrija a causa em uma cópia e repita o ensaio desde o diagnóstico. Em estados incompletos sem evidência da origem, interrompa e solicite revisão dos dados.

## Roteiro de regressão

Use dados fictícios em ambiente descartável.

1. Ensaiar instalação limpa, base anterior à sprint, base parcialmente convertida e base já atualizada. Repetir a atualização em cópia validada e conferir estabilidade dos IDs. Incluir familiares, documentos, parentescos personalizados e IDs diferentes para Filho(a) nos catálogos.
2. Ensaiar referência órfã, descrição ambígua, coluna ausente com dados, duas colunas concorrentes e tripla duplicada. Confirmar interrupção antes das alterações de vínculos. Ensaiar restauração após falha de DDL.
3. Cadastrar dependente e familiar com pessoa existente e nova. Verificar nome, sobrenome, CPF, telefone, gênero e parentesco. Rejeitar duplicidade, titular como próprio familiar/dependente e parentesco inexistente. Confirmar ausência de filiações automáticas.
4. Forçar falha no segundo INSERT em cópia de teste. Verificar rollback da pessoa e recuperação dos campos após erros de nome, telefone, CPF e datas.
5. Criar um parentesco personalizado em cada tela de cadastro de tipos e confirmar disponibilidade nos três módulos. Verificar Avô, Avó, símbolos e descrições repetidas.
6. Usar a mesma pessoa nos três módulos com parentescos distintos. Criar duas filiações para o mesmo par. Editar somente uma, preservar seu ID, rejeitar a tripla duplicada e excluir apenas a escolhida.
7. Editar dados pessoais, RG, CPF e endereço em cada perfil. Os dados pessoais são compartilhados. O parentesco muda somente no vínculo editado. Conferir rejeição de IDs trocados, sessão expirada, CSRF de filiação e acesso sem permissão.
8. Confirmar bloqueio da remoção de dependente com anexo e baixar o documento. Excluir outro dependente sem anexos e um familiar. Conferir listas atualizadas, preservação da pessoa e dos demais vínculos. Confirmar que os endpoints antigos de anexos de familiares retornam HTTP 410 para usuário autorizado.

## Relatório de implementação

O diagnóstico local, somente de leitura, encontrou 21 tipos centrais, 10 dependentes, nenhum familiar, 21 filiações, nenhum anexo de dependente e as nove FKs de relacionamento. O banco consultado ainda usa a tripla como chave primária. A contagem atual não comprova sozinha a correspondência histórica dos dez IDs e parentescos. Não houve limpeza das filiações cuja origem permanece incerta.

### Banco e código compartilhado

| Arquivos | Alteração ou conferência |
|---|---|
| `BD/wegia001.sql` | Catálogo único, PK própria de filiação, tripla única, quatro colunas padronizadas em familiares e FKs diretas dos três vínculos. Mantida a referência dos documentos a `id_dependente`. |
| `BD/wegia002.sql` | Consolidação das 17 descrições originais, sem IDs fixos. |
| `BD/migrations/2092_parentesco.php` | Diagnóstico e aplicação por CLI com conferências de integridade e contagens. Este documento contém o procedimento e os testes. |
| `web/Functions/atendido_parentesco.js` e `funcionario_parentesco.js` | Recuperação da seleção após AJAX, opções criadas como texto e envio de descrições com caracteres especiais. O segundo atualiza também a lista de filiação no perfil. |
| `web/classes/Dependente.php` e `DependenteDTO.php` | Data de nascimento ausente permanece nula durante a edição. Validação de datas preenchidas antes da conversão. |
| `web/classes/Util.php` | Alteração local anterior de espaços preservada. Validações existentes reutilizadas. |
| `web/controle/FuncionarioControle.php` | Conferida a chamada anterior a listarFiliacoes, mantendo as duas chaves da resposta. |
| `web/controle/DependenteControle.php` | Validação do cadastro, envio de parentesco ao DAO e conferência da expedição do documento. |
| `web/controle/FiliacaoControle.php` | Identificação por filiação e funcionário, validação, mensagens de erro e recuperação do formulário de cadastro. |
| `web/dao/FuncionarioDAO.php` | Preservadas as consultas independentes e acrescentado o identificador próprio à lista de filiações. |
| `web/dao/DependenteDAO.php` | Preservado o JOIN direto anterior. Edição da pessoa e do parentesco em uma instrução. |
| `web/dao/FamiliarDAO.php` | Nova consulta compartilhada para lista, perfil e retorno da remoção. Mantém o alias id_dependente na lista. |
| `web/dao/FiliacaoDAO.php` | Validação do catálogo e do CPF, retorno de sobrenome, seleção e alterações restritas ao vínculo do funcionário. lastInsertId é usado somente na criação da pessoa. |

### Remoção dos campos antigos e compatibilidade

| Arquivos | Alteração ou conferência |
|---|---|
| `BD/migrations/2092_pais.php` | Guarda os textos históricos, valida os IDs informados e confere cada filiação antes de retirar as colunas. |
| `web/classes/Pessoa.php` | Retirada dos atributos e argumentos dos nomes dos pais. Integrações que instanciam a classe devem conferir a ordem dos argumentos. |
| `web/controle/` | Revisão dos fluxos de atendidos, funcionários, internos, visitas, saúde, visitantes e voluntários para usar o modelo atualizado. |
| `web/dao/AtendidoDAO.php`, `InternoDAO.php`, `PessoaDAO.php` e `VisitanteDAO.php` | Ajustes nas consultas e no tratamento dos dados pessoais sem as duas colunas de texto. |
| `web/html/pessoa/editar_info_pessoal.php` | Edição dos dados pessoais sem gravação dos nomes antigos. |
| `web/dao/FuncionarioDAO.php` e `BD/wegia001.sql` | Chamada e definição de `cadfuncionario` com 32 parâmetros. |

### Telas e handlers de web/html/funcionario

| Arquivos | Alteração ou conferência |
|---|---|
| `dependente_cadastrar.php` e `dependente_cadastrar_pessoa_nova.php` | O primeiro verifica titular, CPF e duplicidade com bloqueio do titular. O segundo cria pessoa e vínculo na mesma transação. |
| `cadastro_dependente_pessoa_nova.php` | Recuperação de e-mail, parentesco, RG, órgão emissor e data de expedição. Remoção de código duplicado do catálogo. |
| `dependente_listar.php` e `dependente_listar_um.php` | Uso dos DAOs de funcionário e dependente, respectivamente. |
| `dependente_editarDoc.php` e `dependente_editarInfoPessoal.php` | Limitação dos UPDATEs legados ao par pessoa e dependente. Eliminada a escrita em pessoa.filiacao. |
| `dependente_parentesco_listar.php` e `dependente_parentesco_adicionar.php` | Consulta central anterior conferida. Inserção parametrizada com retorno para duplicidade e descrição inválida. |
| `dependente_remover.php` | Exclusão pelo titular e vínculo, bloqueio com anexos e lista atualizada. |
| `profile_dependente.php` | Seletor de parentesco, preenchimento pelo registro carregado e submissão única dos formulários. |
| `profile_funcionario.php` | Nome completo, consulta por CPF, recuperação de formulários, ações por id_filiacao e aviso de exclusão bloqueada. Logs de dados pessoais removidos. |
| `filiacao_editar.php` | URL, busca, redirecionamentos e formulários das três abas usam o ID da filiação. |

### Telas e handlers de web/html/atendido

Os handlers familiares passam a exigir o recurso 12 de Atendido, conforme o perfil e o cadastro. O recurso 11 pertence a Funcionário. Mantida a ação 7. Os nomes antigos em parâmetros de formulário continuam aceitos onde já eram usados.

| Arquivos | Alteração ou conferência |
|---|---|
| `Profile_Atendido.php` | Lista por FamiliarDAO, sobrenome completo e tratamento do retorno da exclusão. |
| `atendido_parentesco_adicionar.php`, `atendido_parentesco_listar.php` e `familiar_parentesco_listar.php` | Gravação e leitura do catálogo central. Os dois endpoints de listagem preservam os aliases do módulo. |
| `cadastro_atendido_parentesco_pessoa_nova.php` | Preservadas as correções de gênero e parentesco. Recuperação de e-mail e CNS e remoção de depuração. |
| `familiar_cadastrar.php` e `familiar_cadastrar_pessoa_nova.php` | Vínculo direto, validação do titular, CPF e catálogo. No segundo, validação do CNS informado, transação e rollback. |
| `familiar_listar.php` e `familiar_listar_um.php` | O primeiro, sem chamada direta encontrada, recebe idatendido e mascara o CPF. O segundo recebe id_dependente como alias de id_familiar. |
| `profile_familiar.php` | Perfil pelo vínculo, edição do parentesco e remoção das chamadas de anexos de funcionários e submissões duplicadas. |
| `familiar_editarInfoPessoal.php`, `familiar_editarDoc.php` e `familiar_editarEndereco.php` | Atualizações limitadas ao familiar e pessoa correspondentes. A primeira edita também o parentesco no vínculo. |
| `familiar_documento.php` e `familiar_docfamiliar.php` | Sem consumidores diretos encontrados. Retornam HTTP 410 após a autorização, impedindo acesso cruzado a anexos de dependentes. Integrações externas devem ser conferidas. |
| `familiar_remover.php` | Exclusão somente pelo par atendido e familiar. Retorna lista com nome, sobrenome, telefone e parentesco. |

### Evidências e limites

Foram feitas verificações de sintaxe PHP e JavaScript, análise estática dos scripts SQL, simulação de AJAX e testes com PDO simulado para parâmetros, isolamento e rollback de filiação. O JavaScript embutido foi analisado com expressões PHP substituídas por valores sintáticos. O diff original continha espaços em Util.php e retorno de carro em FuncionarioControle.php. Os arquivos com esses dois apontamentos foram preservados.

A migração geral foi testada em cópia da master `b9abf028` com dados fictícios, reaplicação e cadastro por `cadfuncionario` com rollback antes da remoção das colunas.

O ensaio de pais confirmou o bloqueio da finalização com dois mapeamentos pendentes, com um pendente e após alteração do texto de origem. Também rejeitou autorreferência e ID inexistente. Entre dois homônimos, o vínculo apontou para o ID indicado manualmente. A finalização preservou o ID da filiação preexistente, criou a segunda filiação e manteve os nomes originais no histórico. O teste confirmou a remoção das duas colunas, a estabilidade do hash do anexo e a ausência de alterações na segunda finalização.

Em uma cópia descartável do ensaio finalizado, foi confirmada a ausência de `pessoa.nome_pai` e `pessoa.nome_mae`. Com dados fictícios, passaram as seguintes verificações em MariaDB 11.8.6 e PHP 8.4.

- `PessoaDAO` inseriu uma pessoa e recuperou o nome pelo ID.
- `FuncionarioDAO` chamou `cadfuncionario` com 32 parâmetros. A consulta por ID e CPF confirmou os campos pessoais e funcionais. O rollback restaurou as contagens iniciais.
- `VisitanteDAO` cadastrou uma visitante, recuperou o ID pelo CPF e consultou os detalhes. As contagens finais de filiações, dependentes e familiares permaneceram iguais às iniciais.

Na interface web, editar e remover o vínculo familiar de Ana preservou seu vínculo de dependente. A consulta ao banco confirmou o hash original do anexo e as duas filiações migradas. O cadastro de Maria como familiar e dependente reutilizou o mesmo ID de pessoa com parentescos distintos.

Os testes de cadastro acima exercitaram os DAOs. Antes de implantar, ensaie a atualização em uma cópia restaurada do backup da instituição, com a versão de MariaDB usada por ela. Confira as pendências da revisão manual e as integrações locais.


### Instalação integrada com a master

A integração simulada com `origin/master` em `b9abf028` combinou os dez arquivos modificados pelos dois lados sem conflito textual. Em uma instância vazia de MariaDB 11.8.6, a importação dos SQLs integrados 001 e 002, omitindo a instrução de remoção do esquema, confirmou os 17 parentescos, Avô e Avó distintos, nove FKs dos vínculos e a FK dos anexos. A tabela de filiação iniciou vazia, com PK automática e unicidade da tripla. A rotina recebeu 32 parâmetros e as duas colunas antigas estavam ausentes. A instalação manteve as duas tabelas de renovação de carnês e a coluna `socio.auto_renovation`.

Ainda falta validar o roteiro completo na versão de MariaDB da instituição. O ensaio de instalação limpa não exercita integrações externas, recuperação após falha de DDL nem todos os formulários e perfis de permissão.
