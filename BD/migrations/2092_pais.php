<?php
declare(strict_types=1);

// Etapa independente, chamada pelo CLI 2092_parentesco.php em janela sem gravações.
const PAIS_LEGADOS = ['nome_pai' => 'Pai', 'nome_mae' => 'Mãe'];

function origemPais(array $campos): string
{
    $partes = [];
    foreach ($campos as $campo => $tipo) {
        $partes[] = "SELECT id_pessoa, '$campo' AS campo, CONVERT($campo USING utf8mb4) AS nome_original
            FROM pessoa WHERE $campo IS NOT NULL";
    }
    return implode(' UNION ALL ', $partes);
}

function prepararPais(PDO $db, string $origem): void
{
    // Histórico independente das exclusões futuras de pessoas e vínculos.
    $db->exec("CREATE TABLE IF NOT EXISTS migracao_2092_pais (
        id_pessoa INT NOT NULL,
        campo ENUM('nome_pai','nome_mae') NOT NULL,
        nome_original LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
        id_filiado INT NULL,
        id_filiacao INT NULL,
        PRIMARY KEY (id_pessoa, campo)
    ) ENGINE=InnoDB");
    $db->exec("INSERT INTO migracao_2092_pais (id_pessoa,campo,nome_original)
        SELECT o.id_pessoa,o.campo,o.nome_original FROM ($origem) o
        LEFT JOIN migracao_2092_pais m ON m.id_pessoa=o.id_pessoa AND BINARY m.campo=BINARY o.campo
        WHERE m.id_pessoa IS NULL");
}

function conferirHistorico(PDO $db, string $origem): void
{
    // Comparação nos dois sentidos, inclusive espaços finais, acentos e valores vazios.
    $join = 'm.id_pessoa=o.id_pessoa AND BINARY m.campo=BINARY o.campo';
    $divergencia = $db->query("SELECT 1 FROM ($origem) o LEFT JOIN migracao_2092_pais m ON $join
        WHERE m.id_pessoa IS NULL OR BINARY m.nome_original <> BINARY o.nome_original
        UNION ALL
        SELECT 1 FROM migracao_2092_pais m LEFT JOIN ($origem) o ON $join
        WHERE o.id_pessoa IS NULL LIMIT 1")->fetchColumn();
    exigir(!$divergencia, 'Histórico incompleto ou divergente. Confira os dados originais antes de continuar.');
}

function mapearGenitor(PDO $db, string $campo, string $titular, string $genitor): void
{
    foreach ([$titular, $genitor] as $id) {
        exigir(filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false, 'ID inválido.');
    }
    $stmt = $db->prepare("UPDATE migracao_2092_pais m JOIN pessoa p ON p.id_pessoa=?
        SET m.id_filiado=p.id_pessoa
        WHERE m.id_pessoa=? AND m.campo=? AND m.id_pessoa<>p.id_pessoa
        AND TRIM(m.nome_original)<>'' AND m.id_filiacao IS NULL");
    $stmt->execute([$genitor, $titular, $campo]);
    exigir($stmt->rowCount() === 1, 'Mapeamento não alterado. Confira os IDs, o campo e se já foi mapeado.');
}

function pendenciasPais(PDO $db): int
{
    $n = (int)$db->query("SELECT COUNT(*) FROM migracao_2092_pais m
        LEFT JOIN pessoa p ON p.id_pessoa=m.id_filiado
        WHERE (TRIM(m.nome_original)<>'' AND (p.id_pessoa IS NULL OR m.id_pessoa=m.id_filiado))
           OR (TRIM(m.nome_original)='' AND (m.id_filiado IS NOT NULL OR m.id_filiacao IS NOT NULL))")->fetchColumn();
    echo "Mapeamentos de pais pendentes ou inválidos — $n\n";
    return $n;
}

function finalizarPais(PDO $db, array $campos, string $origem): void
{
    exigir(planejarCadfuncionario($db) === null, 'Atualize cadfuncionario antes da finalização.');
    $db->beginTransaction();
    conferirHistorico($db, $origem);
    exigir(pendenciasPais($db) === 0, 'Resolva todos os mapeamentos antes de remover as colunas.');

    foreach ($campos as $campo => $tipo) {
        $stmt = $db->prepare('SELECT id_parentesco FROM parentesco WHERE BINARY descricao = BINARY ?');
        $stmt->execute([$tipo]);
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        exigir(count($ids) === 1, "Catálogo inválido para $tipo.");
        $id = (int)$ids[0];
        $join = 'f.id_pessoa=m.id_pessoa AND f.id_filiado=m.id_filiado AND f.id_parentesco=?';
        $stmt = $db->prepare("INSERT INTO filiacao (id_pessoa,id_filiado,id_parentesco)
            SELECT m.id_pessoa,m.id_filiado,? FROM migracao_2092_pais m
            LEFT JOIN filiacao f ON $join
            WHERE m.campo=? AND m.id_filiado IS NOT NULL AND m.id_filiacao IS NULL AND f.id_filiacao IS NULL");
        $stmt->execute([$id, $id, $campo]);
        $stmt = $db->prepare("UPDATE migracao_2092_pais m JOIN filiacao f ON $join
            SET m.id_filiacao=f.id_filiacao WHERE m.campo=? AND m.id_filiacao IS NULL");
        $stmt->execute([$id, $campo]);
        $stmt = $db->prepare("SELECT COUNT(*) FROM migracao_2092_pais m LEFT JOIN filiacao f
            ON $join AND f.id_filiacao=m.id_filiacao
            WHERE m.campo=? AND TRIM(m.nome_original)<>'' AND f.id_filiacao IS NULL");
        $stmt->execute([$id, $campo]);
        $faltam = (int)$stmt->fetchColumn();
        $stmt->closeCursor();
        exigir($faltam === 0, "Falha ao conferir vínculos de $tipo.");
    }
    $db->commit();
    // DDL com commit implícito. Uma nova execução reutiliza as triplas conferidas.
    conferirHistorico($db, $origem);
    $remover = array_map(static fn($c) => "DROP COLUMN `$c`", array_keys($campos));
    $db->exec('ALTER TABLE pessoa ' . implode(', ', $remover));
    echo "Filiações conferidas. Colunas antigas removidas e histórico preservado.\n";
}

function processarPais(PDO $db, array $argv): void
{
    $campos = array_intersect_key(PAIS_LEGADOS, colunas($db, 'pessoa'));
    if (!$campos) {
        echo "Sem colunas legadas de pais. Nenhuma alteração.\n";
        return;
    }
    $indices = indices($db, 'filiacao');
    exigir(($indices['PRIMARY'] ?? '') === 'id_filiacao'
        && in_array(TRIPLA, $indices, true), 'Conclua primeiro a migração de parentesco.');
    $estado = inspecionar($db);
    exigir(!$estado['faltantes'] && count(chaves($db, 'filiacao')) === 3, 'Confira a migração de parentesco.');
    foreach ($estado['planos'] as $plano) {
        exigir($plano['origem'] === 'parentesco', 'Conclua a conversão dos vínculos antes de mapear os pais.');
    }
    $origem = origemPais($campos);
    if ($argv[1] === '--preparar-pais') {
        prepararPais($db, $origem);
    }
    exigir($db->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()
        AND TABLE_NAME='migracao_2092_pais'")->fetchColumn() === 'InnoDB', 'Execute --preparar-pais.');
    conferirHistorico($db, $origem);
    if ($argv[1] === '--finalizar-pais') {
        finalizarPais($db, $campos, $origem);
        return;
    }
    if (isset($argv[2])) {
        $campo = $argv[1] === '--mapear-pai' ? 'nome_pai' : 'nome_mae';
        exigir(isset($campos[$campo]), 'Campo de origem ausente.');
        mapearGenitor($db, $campo, $argv[2], $argv[3]);
    }
    $pendentes = pendenciasPais($db);
    if ($argv[1] === '--verificar-pais' && $pendentes > 0) {
        exit(2);
    }
}
