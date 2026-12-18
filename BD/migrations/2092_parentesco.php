<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$acao = $argv[1] ?? '';
$mapear = in_array($acao, ['--mapear-pai', '--mapear-mae'], true);
if ($mapear ? count($argv) !== 4 : (count($argv) !== 2 || !in_array($acao, [
    '--verificar', '--aplicar', '--preparar-pais', '--verificar-pais', '--finalizar-pais',
], true))) {
    fwrite(STDERR, "Opção ou argumentos inválidos. Consulte 2092_parentesco.md.\n");
    exit(1);
}

require dirname(__DIR__, 2) . '/web/config.php';

const CATALOGOS = [
    'parentesco' => ['id_parentesco', 'descricao'],
    'funcionario_dependente_parentesco' => ['id_parentesco', 'descricao'],
    'atendido_parentesco' => ['idatendido_parentesco', 'parentesco'],
];
const VINCULOS = [
    'funcionario_dependentes' => [
        'id_dependente' => 'id_dependente',
        'id_funcionario' => 'id_funcionario',
        'id_pessoa' => 'id_pessoa',
        'id_parentesco' => 'id_parentesco',
    ],
    'atendido_familiares' => [
        'id_familiar' => 'idatendido_familiares',
        'id_atendido' => 'atendido_idatendido',
        'id_pessoa' => 'pessoa_id_pessoa',
        'id_parentesco' => 'atendido_parentesco_idatendido_parentesco',
    ],
];
const TITULARES = [
    'id_funcionario' => ['funcionario', 'id_funcionario'],
    'id_atendido' => ['atendido', 'idatendido'],
    'id_pessoa' => ['pessoa', 'id_pessoa'],
    'id_filiado' => ['pessoa', 'id_pessoa'],
    'id_parentesco' => ['parentesco', 'id_parentesco'],
];
const TRIPLA = 'id_pessoa,id_filiado,id_parentesco';
const DESCRICAO = 'VARCHAR(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL';

function exigir(bool $ok, string $mensagem): void
{
    if (!$ok) {
        throw new RuntimeException($mensagem);
    }
}

function colunas(PDO $db, string $t): array
{
    $q = $db->prepare('SELECT COLUMN_NAME, EXTRA, IS_NULLABLE, COLLATION_NAME, CHARACTER_MAXIMUM_LENGTH
        FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $q->execute([$t]);
    return $q->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
}

function indices(PDO $db, string $t): array
{
    $q = $db->prepare('SELECT INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX)
        FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
        AND NON_UNIQUE = 0 AND SUB_PART IS NULL GROUP BY INDEX_NAME');
    $q->execute([$t]);
    return $q->fetchAll(PDO::FETCH_KEY_PAIR);
}

function chaves(PDO $db, string $t): array
{
    $q = $db->prepare('SELECT COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME,
        REFERENCED_TABLE_SCHEMA = DATABASE() AS local_fk FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL');
    $q->execute([$t]);
    $fks = [];
    foreach ($q as $r) {
        $c = $r['COLUMN_NAME'];
        exigir($r['local_fk'] && !isset($fks[$c]), "FK ambígua em $t.$c");
        $fks[$c] = [$r['REFERENCED_TABLE_NAME'], $r['REFERENCED_COLUMN_NAME'], $r['CONSTRAINT_NAME']];
    }
    return $fks;
}

function conferirReferencia(PDO $db, string $t, string $c, string $destino, string $pk): void
{
    $orfao = $db->query("SELECT 1 FROM $t v LEFT JOIN $destino d ON d.$pk = v.$c
        WHERE d.$pk IS NULL LIMIT 1")->fetchColumn();
    exigir(!$orfao, "Referência nula ou inexistente em $t.$c");
}

function conferirDestino(array $fks, string $c, array $esperado): void
{
    exigir(array_slice($fks[$c] ?? [], 0, 2) === $esperado, "FK de $c incompatível com {$esperado[0]}");
}

// Compara o conteúdo dos vínculos sem registrar dados pessoais.
function resumo(PDO $db, string $sql): array
{
    $hash = hash_init('sha256');
    $n = 0;
    $q = $db->query($sql);
    while ($linha = $q->fetch(PDO::FETCH_NUM)) {
        hash_update($hash, serialize(array_map('strval', $linha)));
        ++$n;
    }
    return [$n, hash_final($hash)];
}

function inspecionar(PDO $db): array
{
    $tabelas = $db->query("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('parentesco','filiacao','funcionario_dependentes',
            'atendido_familiares','funcionario_dependentes_docs','pessoa','funcionario','atendido')")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach ($tabelas as $t => $engine) {
        exigir($engine === 'InnoDB', "Verifique o mecanismo de armazenamento de $t");
    }
    $tipos = ['Avô', 'Avó', 'Pai', 'Mãe', 'Tio', 'Tia', 'Outro', 'Companheiro(a)', 'Cônjuge',
        'Enteado(a)', 'Ex-cônjuge', 'Filho(a)', 'Irmão(ã)', 'Neto(a)', 'Pais',
        'Outra relação de dependência', 'Responsável'];
    $catalogos = [];
    foreach (CATALOGOS as $t => [$pk, $nome]) {
        $cols = colunas($db, $t);
        if (!$cols) {
            continue;
        }
        exigir(isset($cols[$pk], $cols[$nome]) && (indices($db, $t)['PRIMARY'] ?? '') === $pk,
            "Estrutura inesperada em $t");
        if ($t === 'parentesco') {
            exigir((int)$cols[$nome]['CHARACTER_MAXIMUM_LENGTH'] <= 128,
                'A coluna descricao ultrapassa 128 caracteres. Revise a largura antes de migrar.');
            exigir(str_contains($cols[$pk]['EXTRA'], 'auto_increment'), 'Verifique o AUTO_INCREMENT de parentesco');
        }
        $valores = $db->query("SELECT $pk, $nome FROM $t")->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($valores as $id => $valor) {
            exigir(is_string($valor) && trim($valor) !== '' && trim($valor) === $valor
                && mb_strlen($valor, 'UTF-8') <= 128, "Descrição inválida em $t, ID $id");
        }
        exigir(count(array_unique($valores, SORT_STRING)) === count($valores), "Descrição repetida em $t");
        $catalogos[$t] = $valores;
        $tipos = array_merge($tipos, array_values($valores));
    }
    $faltantes = array_diff(array_unique($tipos, SORT_STRING), $catalogos['parentesco'] ?? []);

    $planos = $resumos = [];
    foreach (VINCULOS as $t => $nomes) {
        $cols = colunas($db, $t);
        $fks = chaves($db, $t);
        $campos = [];
        exigir(!isset($cols['id_filiacao']), "$t usa id_filiacao. Requer revisão da origem dos vínculos.");
        foreach ($nomes as $novo => $antigo) {
            $opcoes = array_values(array_intersect(array_unique([$novo, $antigo]), array_keys($cols)));
            exigir(count($opcoes) === 1 || (!$opcoes && $novo === 'id_parentesco'), "Coluna ambígua ou ausente em $t.$novo");
            $campos[$novo] = $opcoes[0] ?? null;
        }
        [$pk, $titular, $pessoa, $par] = array_values($campos);
        exigir((indices($db, $t)['PRIMARY'] ?? '') === $pk && str_contains($cols[$pk]['EXTRA'], 'auto_increment'),
            "Chave primária inesperada em $t");
        foreach (array_slice($campos, 1, 2, true) as $novo => $atual) {
            $alvo = TITULARES[$novo];
            if (isset($fks[$atual])) {
                conferirDestino($fks, $atual, $alvo);
            }
            conferirReferencia($db, $t, $atual, ...$alvo);
        }
        $origem = $fks[$par][0] ?? null;
        if ($origem === null) {
            exigir(!$db->query("SELECT 1 FROM $t LIMIT 1")->fetchColumn(),
                "$t tem registros sem FK de parentesco. Comprove a origem antes de prosseguir.");
            $resumos[$t] = [0, hash('sha256', '')];
        } else {
            exigir(isset($catalogos[$origem]), "Catálogo desconhecido em $t");
            [$chave, $nome] = CATALOGOS[$origem];
            conferirDestino($fks, $par, [$origem, $chave]);
            conferirReferencia($db, $t, $par, $origem, $chave);
            $resumos[$t] = resumo($db, "SELECT v.$pk,v.$titular,v.$pessoa,c.$nome FROM $t v
                JOIN $origem c ON c.$chave = v.$par ORDER BY v.$pk");
        }
        $planos[$t] = compact('campos', 'origem', 'fks', 'cols');
    }
    $docs = 'funcionario_dependentes_docs';
    conferirReferencia($db, $docs, 'id_dependente', 'funcionario_dependentes', 'id_dependente');
    conferirDestino(chaves($db, $docs), 'id_dependente', ['funcionario_dependentes', 'id_dependente']);
    $resumos[$docs] = resumo($db, "SELECT id_doc,id_dependente,id_docdependentes FROM $docs ORDER BY id_doc");

    $fi = colunas($db, 'filiacao');
    $resumos['filiacao'] = [0, hash('sha256', '')];
    if ($fi) {
        $fks = chaves($db, 'filiacao');
        foreach (explode(',', TRIPLA) as $c) {
            exigir(isset($fi[$c]) && $fi[$c]['IS_NULLABLE'] === 'NO', "Verifique filiacao.$c");
            if (isset($fks[$c])) {
                conferirDestino($fks, $c, TITULARES[$c]);
            }
            conferirReferencia($db, 'filiacao', $c, ...TITULARES[$c]);
        }
        $unicos = indices($db, 'filiacao');
        foreach ($unicos as $indice) {
            exigir(in_array($indice, [TRIPLA, 'id_filiacao'], true), 'Revise a unicidade existente de filiacao');
        }
        $pk = $unicos['PRIMARY'] ?? '';
        exigir($pk === TRIPLA || $pk === 'id_filiacao', 'Chave primária inesperada em filiacao');
        if (isset($fi['id_filiacao'])) {
            exigir($pk === 'id_filiacao' && str_contains($fi['id_filiacao']['EXTRA'], 'auto_increment'),
                'Verifique os IDs existentes de filiacao');
        }
        exigir(!$db->query('SELECT 1 FROM filiacao GROUP BY ' . TRIPLA . ' HAVING COUNT(*) > 1 LIMIT 1')->fetchColumn(),
            'Filiações duplicadas. Nenhuma será removida.');
        $resumos['filiacao'] = resumo($db, 'SELECT ' . TRIPLA . ' FROM filiacao ORDER BY ' . TRIPLA);
    }

    foreach ($resumos as $t => [$n]) {
        echo "$t — $n registros\n";
    }
    echo count($faltantes) . " descrições a incorporar.\n";
    return compact('planos', 'resumos', 'faltantes', 'catalogos', 'fi');
}

function consolidar(PDO $db, array $estado): void
{
    $def = DESCRICAO;
    $cols = colunas($db, 'parentesco');
    if (!$cols) {
        $db->exec("CREATE TABLE parentesco (id_parentesco INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            descricao $def, UNIQUE KEY parentesco_descricao_UNIQUE (descricao)) ENGINE=InnoDB");
    } else {
        $d = $cols['descricao'];
        if ($d['COLLATION_NAME'] !== 'utf8mb4_bin' || (int)$d['CHARACTER_MAXIMUM_LENGTH'] !== 128
            || $d['IS_NULLABLE'] !== 'NO') {
            $db->exec("ALTER TABLE parentesco MODIFY descricao $def");
        }
        if (!in_array('descricao', indices($db, 'parentesco'), true)) {
            $db->exec('ALTER TABLE parentesco ADD UNIQUE KEY parentesco_descricao_UNIQUE (descricao)');
        }
    }
    $db->beginTransaction();
    $stmt = $db->prepare('INSERT INTO parentesco (descricao) VALUES (?)');
    foreach ($estado['faltantes'] as $descricao) {
        $stmt->execute([$descricao]);
    }
    $destinos = $db->query('SELECT id_parentesco,descricao FROM parentesco')->fetchAll(PDO::FETCH_KEY_PAIR);
    exigir(!array_diff_assoc($estado['catalogos']['parentesco'] ?? [], $destinos), 'IDs do catálogo divergentes');
    foreach ($estado['catalogos'] as $t => $valores) {
        exigir(!array_diff($valores, $destinos), "Falha no mapeamento de $t");
    }
    // Validar os dois mapas antes da primeira alteração nas tabelas de vínculos.
    foreach ($estado['planos'] as $t => $plano) {
        if ($plano['origem'] && $plano['origem'] !== 'parentesco') {
            $join = mapaParentescos($plano);
            $n = $db->query("SELECT COUNT(*) FROM $t v $join")->fetchColumn();
            exigir((int)$n === $estado['resumos'][$t][0], "Mapa incompleto em $t");
        }
    }
    $db->commit();
}

function mapaParentescos(array $plano): string
{
    $origem = $plano['origem'];
    $par = $plano['campos']['id_parentesco'];
    [$chave, $nome] = CATALOGOS[$origem];
    return "JOIN $origem c ON c.$chave = v.$par
            JOIN parentesco p ON p.descricao = CONVERT(c.$nome USING utf8mb4) COLLATE utf8mb4_bin";
}

function migrarVinculo(PDO $db, string $t, array $plano): void
{
    $campos = $plano['campos'];
    $fks = $plano['fks'];
    $origem = $plano['origem'];
    $par = $campos['id_parentesco'];
    // Renomear antes de soltar a FK antiga. Se o DDL falhar, a origem continua identificável.
    $renomes = [];
    foreach ($campos as $novo => $atual) {
        if ($atual && $atual !== $novo) {
            $renomes[] = "RENAME COLUMN `$atual` TO `$novo`";
        }
    }
    if ($renomes) {
        echo "Renomeando colunas de $t.\n";
        $db->exec("ALTER TABLE $t " . implode(', ', $renomes));
        $fks = chaves($db, $t);
        $plano['cols'] = colunas($db, $t);
        foreach ($campos as $novo => $atual) {
            if ($atual) {
                exigir(isset($plano['cols'][$novo]), "Renomeação incompleta em $t.$novo");
                $campos[$novo] = $novo;
            }
        }
        $plano['campos'] = $campos;
        $par = $campos['id_parentesco'];
        exigir(($fks[$par][0] ?? null) === $origem, "Origem alterada em $t");
    }
    if ($origem && $origem !== 'parentesco') {
        echo "Convertendo os parentescos de $t.\n";
        $join = mapaParentescos($plano);
        $fk = str_replace('`', '``', $fks[$par][2]);
        $db->exec("ALTER TABLE $t DROP FOREIGN KEY `$fk`");
        unset($fks[$par]);
        $db->beginTransaction();
        $db->exec("UPDATE $t v $join SET v.$par = p.id_parentesco");
        conferirReferencia($db, $t, $par, 'parentesco', 'id_parentesco');
        $db->commit();
    }
    $alteracoes = [];
    foreach ($campos as $novo => $atual) {
        $auto = $novo === array_key_first($campos) ? ' AUTO_INCREMENT' : '';
        if (!$atual) {
            $alteracoes[] = "ADD COLUMN $novo INT NOT NULL";
        } elseif ($plano['cols'][$atual]['IS_NULLABLE'] !== 'NO') {
            $alteracoes[] = "MODIFY COLUMN $novo INT NOT NULL$auto";
        }
        if (isset(TITULARES[$novo]) && !isset($fks[$atual])) {
            [$destino, $pk] = TITULARES[$novo];
            $alteracoes[] = "ADD FOREIGN KEY ($novo) REFERENCES $destino ($pk)";
        }
    }
    if ($alteracoes) {
        echo "Finalizando colunas e chaves de $t.\n";
        $db->exec("ALTER TABLE $t " . implode(', ', $alteracoes));
    }
}

// Versão da PR congelada aqui para não depender de futuros dumps de instalação.
const CADFUNCIONARIO = <<<'SQL'
CREATE PROCEDURE `cadfuncionario`(IN `nome` VARCHAR(100), IN `sobrenome` VARCHAR(100), IN `cpf` VARCHAR(40),
  IN `senha` VARCHAR(70), IN `sexo` CHAR(1), IN `email` VARCHAR(100), IN `telefone` VARCHAR(100),
  IN `data_nascimento` DATE, IN `imagem` LONGTEXT, IN `cep` VARCHAR(100),
  IN `estado` VARCHAR(50), IN `cidade` VARCHAR(40), IN `bairro` VARCHAR(40),
  IN `logradouro` VARCHAR(40), IN `numero_endereco` VARCHAR(100), IN `complemento` VARCHAR(50),
  IN `ibge` VARCHAR(20), IN `registro_geral` VARCHAR(20), IN `orgao_emissor` VARCHAR(120),
  IN `data_expedicao` DATE,
  IN `tipo_sanguineo` VARCHAR(50), IN `data_admissao` DATE, IN `pis` VARCHAR(140),
  IN `ctps` VARCHAR(150), IN `uf_ctps` VARCHAR(200), IN `numero_titulo` VARCHAR(150),
  IN `zona` VARCHAR(300), IN `secao` VARCHAR(400), IN `certificado_reservista_numero` VARCHAR(100),
  IN `certificado_reservista_serie` VARCHAR(100), IN `id_situacao` INT,IN `id_cargo` INT)
begin

declare idP int;
declare idF int;

insert into pessoa(cpf, senha, nome, sobrenome, sexo, email, telefone,data_nascimento,imagem,cep ,estado,cidade, bairro, logradouro, numero_endereco,
complemento,ibge,registro_geral,orgao_emissor,data_expedicao, tipo_sanguineo)
values(cpf, senha, nome, sobrenome, sexo, email, telefone,data_nascimento,imagem, cep ,estado,cidade, bairro, logradouro, numero_endereco,
complemento,ibge,registro_geral,orgao_emissor,data_expedicao, tipo_sanguineo);

select max(id_pessoa) into idP FROM pessoa;

insert into funcionario(id_pessoa,id_cargo,id_situacao,data_admissao,pis,ctps,
uf_ctps,numero_titulo,zona,secao,certificado_reservista_numero,certificado_reservista_serie)
values(idP,id_cargo,id_situacao,data_admissao,pis,ctps,uf_ctps,numero_titulo,zona,secao,certificado_reservista_numero,certificado_reservista_serie);

END
SQL;

function normalizarRotina(string $sql): string
{
    return preg_replace('/\s+/', ' ', trim($sql));
}

function planejarCadfuncionario(PDO $db): ?string
{
    $existe = $db->query("SELECT COUNT(*) FROM information_schema.ROUTINES
        WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = 'PROCEDURE'
        AND ROUTINE_NAME = 'cadfuncionario'")->fetchColumn();
    if (!$existe) {
        echo "cadfuncionario ausente — criar.\n";
        return CADFUNCIONARIO;
    }

    $rotina = $db->query('SHOW CREATE PROCEDURE cadfuncionario')->fetch();
    return compararCadfuncionario($rotina['Create Procedure'] ?? '');
}

function compararCadfuncionario(string $sql): ?string
{
    exigir((bool)preg_match('/^CREATE (DEFINER=`(?:[^`]|``)*`@`(?:[^`]|``)*` )PROCEDURE /', $sql, $partes),
        'Confira a definição e as permissões de leitura de cadfuncionario.');
    $atual = normalizarRotina(substr_replace($sql, '', strlen('CREATE '), strlen($partes[1])));
    $alvo = normalizarRotina(CADFUNCIONARIO);
    if ($atual === $alvo) {
        echo "cadfuncionario compatível.\n";
        return null;
    }

    // Só substituir o modelo conhecido da master. Não sobrescrever rotinas customizadas.
    $legado = str_replace('IN `data_expedicao` DATE,',
        'IN `data_expedicao` DATE, IN `nome_pai` VARCHAR(100), IN `nome_mae` VARCHAR(100),', $alvo);
    $legado = str_replace('data_expedicao, tipo_sanguineo)', 'data_expedicao, nome_pai, nome_mae, tipo_sanguineo)', $legado);
    exigir($atual === $legado, 'cadfuncionario personalizada. Revise a assinatura e o corpo antes de aplicar.');
    echo "cadfuncionario da master — atualizar de 34 para 32 parâmetros.\n";
    return 'CREATE ' . $partes[1] . substr(CADFUNCIONARIO, strlen('CREATE '));
}

function atualizarCadfuncionario(PDO $db, string $sql): void
{
    // Somente a substituição da versão conhecida traz DEFINER explícito.
    if (str_starts_with($sql, 'CREATE DEFINER=')) {
        if (stripos($db->getAttribute(PDO::ATTR_SERVER_VERSION), 'MariaDB') !== false) {
            $sql = 'CREATE OR REPLACE ' . substr($sql, strlen('CREATE '));
        } else {
            $db->exec('DROP PROCEDURE cadfuncionario');
        }
    }
    $db->exec($sql);
    exigir(planejarCadfuncionario($db) === null, 'Falha ao atualizar cadfuncionario.');
}

function migrarFiliacao(PDO $db, array $cols): void
{
    $tripla = TRIPLA;
    if (!$cols) {
        $db->exec(<<<'SQL'
CREATE TABLE filiacao (
  id_filiacao INT NOT NULL AUTO_INCREMENT,
  id_pessoa INT NOT NULL,
  id_filiado INT NOT NULL,
  id_parentesco INT NOT NULL,
  PRIMARY KEY (id_filiacao),
  UNIQUE KEY uq_filiacao_vinculo (id_pessoa, id_filiado, id_parentesco),
  INDEX fk_filiacao_filiado_idx (id_filiado),
  INDEX fk_filiacao_parentesco_idx (id_parentesco),
  CONSTRAINT fk_filiacao_pessoa
    FOREIGN KEY (id_pessoa)
    REFERENCES pessoa (id_pessoa)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_filiacao_filiado
    FOREIGN KEY (id_filiado)
    REFERENCES pessoa (id_pessoa)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT fk_filiacao_parentesco
    FOREIGN KEY (id_parentesco)
    REFERENCES parentesco (id_parentesco)
    ON DELETE RESTRICT
    ON UPDATE CASCADE)
ENGINE = InnoDB
SQL);
    } else {
        $indices = indices($db, 'filiacao');
        unset($indices['PRIMARY']);
        if (!in_array($tripla, $indices, true)) {
            // Manter índice de suporte à FK de id_pessoa antes de trocar a PK.
            $db->exec("ALTER TABLE filiacao ADD UNIQUE KEY uq_filiacao_vinculo ($tripla)");
        }
        if (!isset($cols['id_filiacao'])) {
            $db->exec('ALTER TABLE filiacao DROP PRIMARY KEY,
                ADD COLUMN id_filiacao INT NOT NULL AUTO_INCREMENT FIRST, ADD PRIMARY KEY (id_filiacao)');
        }
    }
    $fks = chaves($db, 'filiacao');
    foreach (explode(',', $tripla) as $c) {
        if (!isset($fks[$c])) {
            [$t, $pk] = TITULARES[$c];
            $delete = $c === 'id_pessoa' ? 'CASCADE' : 'RESTRICT';
            $db->exec("ALTER TABLE filiacao ADD CONSTRAINT fk_filiacao_$c FOREIGN KEY ($c)
                REFERENCES $t ($pk) ON DELETE $delete ON UPDATE CASCADE");
        }
    }
}

try {
    exigir(in_array(DB_HOST, ['localhost', '127.0.0.1', '::1'], true), 'Use uma cópia local do banco.');
    $db = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASSWORD, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false,
    ]);
    echo 'Banco local ' . DB_NAME . PHP_EOL;
    exigir((int)$db->query('SELECT @@foreign_key_checks')->fetchColumn() === 1, 'Ative as FKs.');
    if (!in_array($acao, ['--verificar', '--aplicar'], true)) {
        require __DIR__ . '/2092_pais.php';
        processarPais($db, $argv);
        exit(0);
    }
    if (array_intersect(['nome_pai', 'nome_mae'], array_keys(colunas($db, 'pessoa')))) {
        echo "Colunas de pais legadas presentes. Após --aplicar, use --preparar-pais para a revisão manual.\n";
    }
    $antes = inspecionar($db);
    $rotina = planejarCadfuncionario($db);
    if (!isset($antes['catalogos']['parentesco'])) {
        echo "Tabela parentesco ausente — criar.\n";
    }
    if (isset($antes['fi']['id_filiacao'])) {
        $idsAnteriores = resumo($db, 'SELECT id_filiacao,' . TRIPLA . ' FROM filiacao ORDER BY id_filiacao');
    }
    foreach ($antes['planos'] as $t => $plano) {
        echo "$t — origem " . ($plano['origem'] ?? 'sem registros') . PHP_EOL;
    }
    if (!$antes['fi']) {
        echo "Tabela filiacao ausente — criar vazia com PK, tripla única e três FKs.\n";
    } else {
        echo isset($antes['fi']['id_filiacao']) ? "ID de filiação existente.\n" : "ID de filiação a criar.\n";
    }
    if ($argv[1] === '--verificar') {
        exit("Diagnóstico concluído sem alterações.\n");
    }

    consolidar($db, $antes);
    foreach ($antes['planos'] as $t => $plano) {
        migrarVinculo($db, $t, $plano);
    }
    migrarFiliacao($db, $antes['fi']);
    $depois = inspecionar($db);
    exigir(!$depois['faltantes'] && $antes['resumos'] === $depois['resumos'], 'Divergência de dados após migração');
    foreach ($depois['planos'] as $t => $plano) {
        exigir(array_keys($plano['campos']) === array_values($plano['campos'])
            && $plano['origem'] === 'parentesco' && count($plano['fks']) === 3, "Verifique as FKs e colunas de $t");
    }
    if (isset($idsAnteriores)) {
        exigir($idsAnteriores === resumo($db, 'SELECT id_filiacao,' . TRIPLA . ' FROM filiacao ORDER BY id_filiacao'),
            'IDs de filiação divergentes');
    }
    $indices = indices($db, 'filiacao');
    exigir($indices['PRIMARY'] === 'id_filiacao' && in_array(TRIPLA, $indices, true)
        && count(chaves($db, 'filiacao')) === 3, 'Verifique as chaves de filiacao');
    if ($rotina !== null) {
        atualizarCadfuncionario($db, $rotina);
    }
    echo "Migração concluída. Catálogos anteriores preservados.\n";
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    $erro = $e instanceof PDOException ? 'SQLSTATE ' . $e->getCode() . ', código ' . ($e->errorInfo[1] ?? '-') : $e->getMessage();
    fwrite(STDERR, "Interrompido na linha {$e->getLine()} — $erro. Consulte 2092_parentesco.md.\n");
    exit(1);
}
