<?php

$config_path = "config.php";
if (file_exists($config_path)) {
    require_once $config_path;
} else {
    while (true) {
        $config_path = "../" . $config_path;
        if (file_exists($config_path)) break;
    }
    require_once $config_path;
}
require_once ROOT . "/dao/Conexao.php";
require_once ROOT . "/classes/Agenda.php";
require_once ROOT . "/classes/AgendaAlocacao.php";
require_once ROOT . "/classes/AgendaEquipe.php";
require_once ROOT . "/classes/AgendaEquipeMembro.php";
require_once ROOT . "/classes/AgendaEquipeDivisao.php";

class AgendaDAO
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        isset($pdo) ? $this->pdo = $pdo : $this->pdo = Conexao::connect();
    }

    // -------------------------------------------------------
    // AGENDA
    // -------------------------------------------------------

    public function incluirAgenda(Agenda $agenda)
    {
        $sql = "INSERT INTO agenda (descricao, id_status)
                VALUES (:descricao, :id_status)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':descricao', $agenda->getDescricao());
        $stmt->bindValue(':id_status', $agenda->getId_status(), PDO::PARAM_INT);
        $stmt->execute();
        return $this->pdo->lastInsertId();
    }

    public function listarAgendas()
    {
        $sql = "SELECT a.id, a.descricao, s.descricao as status
                FROM agenda a
                INNER JOIN agenda_status s ON a.id_status = s.id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarAgendaPorId(int $id)
    {
        $sql = "SELECT a.id, a.descricao, s.descricao as status
                FROM agenda a
                INNER JOIN agenda_status s ON a.id_status = s.id
                WHERE a.id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function alterarAgenda(Agenda $agenda)
    {
        $sql = "UPDATE agenda SET
                    descricao = :descricao,
                    id_status = :id_status
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':descricao', $agenda->getDescricao());
        $stmt->bindValue(':id_status', $agenda->getId_status(), PDO::PARAM_INT);
        $stmt->bindValue(':id',        $agenda->getId(), PDO::PARAM_INT);
        $stmt->execute();
    }

    public function excluirAgenda(int $id)
    {
        $sql = "DELETE FROM agenda WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function listarStatus()
    {
        $sql = "SELECT id, descricao FROM agenda_status";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // -------------------------------------------------------
    // AGENDA ALOCACAO
    // -------------------------------------------------------

    public function existeAlocacaoSobreposta(int $idAgenda, int $idEquipe, string $inicio, string $fim, int $intervalo, string $turnoInicio, string $turnoFim, ?int $excludeId = null): bool
    {
        // Gera os dias reais de plantão do novo período, respeitando o intervalo
        $periodosCandidatos = $this->gerarPeriodos($inicio, $fim, $intervalo, $turnoInicio, $turnoFim);

        if (empty($periodosCandidatos)) {
            return false;
        }

        $sql = "SELECT p.data_inicio, p.data_fim
                FROM agenda_alocacao_periodo p
                INNER JOIN agenda_alocacao a ON p.id_alocacao = a.id
                WHERE a.id_agenda = :id_agenda
                AND a.id_equipe = :id_equipe";
        if ($excludeId) {
            $sql .= " AND a.id != :exclude_id";
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_agenda', $idAgenda, PDO::PARAM_INT);
        $stmt->bindValue(':id_equipe', $idEquipe, PDO::PARAM_INT);
        if ($excludeId) {
            $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        }
        $stmt->execute();
        $periodosExistentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Compara dia-a-dia se algum período real coincide
        foreach ($periodosCandidatos as $candidato) {
            foreach ($periodosExistentes as $existente) {
                if ($candidato['inicio'] <= $existente['data_fim'] && $candidato['fim'] >= $existente['data_inicio']) {
                    return true;
                }
            }
        }

        return false;
    }

    /*
     Gera os intervalos do plantão (data_inicio/data_fim) de uma alocação,
     respeitando o intervalo entre plantões e o turno da equipe.
     Usa a mesma lógica de incluirAlocacao()/alterarAlocacao() para o "fatiamento" de dias.
     */
    private function gerarPeriodos(string $inicio, string $fim, int $intervalo, string $turnoInicio, string $turnoFim): array
    {
        $periodos = [];
        $inicioDt = new DateTime($inicio);
        $fimDt    = new DateTime($fim);
        $step     = $intervalo > 0 ? $intervalo + 1 : 1;

        $current = clone $inicioDt;
        while ($current <= $fimDt) {
            $startDt = new DateTime($current->format('Y-m-d') . ' ' . $turnoInicio);
            $endDt   = new DateTime($current->format('Y-m-d') . ' ' . $turnoFim);

            if ($turnoFim <= $turnoInicio) {
                $endDt->modify('+1 day');
            }

            $periodos[] = [
                'inicio' => $startDt->format('Y-m-d H:i:s'),
                'fim'    => $endDt->format('Y-m-d H:i:s'),
            ];

            $current->modify('+' . $step . ' days');
        }

        return $periodos;
    }

    private function aplicarRodizioDivisoes($idAlocacao)
    {
        $sqlPeriodos = "SELECT id, data_inicio, data_fim FROM agenda_alocacao_periodo WHERE id_alocacao = ? ORDER BY data_inicio ASC, id ASC";

        $stmtPeriodos = $this->pdo->prepare($sqlPeriodos);
        $stmtPeriodos->execute([$idAlocacao]);
        $periodos = $stmtPeriodos->fetchAll(PDO::FETCH_ASSOC);

        if (count($periodos) < 2) {
            return;
        }

        $sqlEquipe = "SELECT id_equipe FROM agenda_alocacao WHERE id = ?";

        $stmtEquipe = $this->pdo->prepare($sqlEquipe);
        $stmtEquipe->execute([$idAlocacao]);

        $alocacao = $stmtEquipe->fetch(PDO::FETCH_ASSOC);

        if (!$alocacao) {
            throw new InvalidArgumentException('Alocação não encontrada.',404);
        }

        $idEquipe = (int)$alocacao['id_equipe'];

        $sqlMembros = "SELECT id_pessoa, id_divisao FROM agenda_equipe_membro  WHERE id_equipe = ? AND ativo = 1 ORDER BY id_pessoa";

        $stmtMembros = $this->pdo->prepare($sqlMembros);
        $stmtMembros->execute([$idEquipe]);

        $membros = $stmtMembros->fetchAll(PDO::FETCH_ASSOC);

        $quantidadeMembros = count($membros);

        if ($quantidadeMembros < 2) {
            return;
        }

        $divisoes = [];

        foreach ($membros as $membro) {
            if($membro['id_divisao'] === null) {
                continue;
            }
            $idDivisao = (int)$membro['id_divisao'];

            if (!isset($divisoes[$idDivisao])) {
                $divisoes[$idDivisao] = $idDivisao;
            }
        }

        $divisoes = array_values($divisoes);

        if (count($divisoes) < 2) {
            return;
        }

        $sqlMembrosPeriodo = "SELECT id_pessoa, id_divisao FROM agenda_membro_periodo WHERE id_periodo = ? AND id_divisao IS NOT NULL";

        $stmtMembrosPeriodo = $this->pdo->prepare($sqlMembrosPeriodo);
        $stmtMembrosPeriodo->execute([$periodos[0]['id']]);

        $sqlAtualiza = "UPDATE agenda_membro_periodo SET id_divisao = ? WHERE id_periodo = ? AND id_pessoa = ?";
        $stmtAtualiza = $this->pdo->prepare($sqlAtualiza);

        $divisaoAnterior = [];
        foreach ($stmtMembrosPeriodo->fetchAll(PDO::FETCH_ASSOC) as $registro) {
            $divisaoAnterior[(int)$registro['id_pessoa']] = (int)$registro['id_divisao'];
        }

        if (empty($divisaoAnterior)) {
            return;
        }

        for ($i = 1; $i < count($periodos); $i++) {
            $idPeriodo = (int)$periodos[$i]['id'];
            $stmtMembrosPeriodo->execute([$idPeriodo]);
            $divisaoPeriodo = [];
            foreach ($stmtMembrosPeriodo->fetchAll(PDO::FETCH_ASSOC) as $registro) {
                $divisaoPeriodo[(int)$registro['id_pessoa']] = (int)$registro['id_divisao'];
            }
            if (empty($divisaoPeriodo)) {
                continue;
            }

            /*
             Tamanhos-alvo de cada divisão (devem se manter constantes).
             Calculados a partir dos membros cadastrados na equipe (e não de
             como o período anterior ficou gravado), para que um dia com
             distribuição errada não se propague aos dias seguintes.
             O dia anterior de cada membro é o resultado do dia anterior;
             para membros sem histórico (ex.: primeiro dia processado), usa
             a própria divisão cadastrada no período.
             */
            $tamanhos = [];

            foreach ($membros as $membro) {
                if ($membro['id_divisao'] === null) {
                    continue;
                }
                $idDivisao = (int)$membro['id_divisao'];
                $tamanhos[$idDivisao] = ($tamanhos[$idDivisao] ?? 0) + 1;
            }

            $divisaoBase = [];

            foreach ($divisaoPeriodo as $idPessoa => $idDivisao) {
                $divisaoBase[$idPessoa] = $divisaoAnterior[$idPessoa] ?? $idDivisao;
            }

            $divisaoAnterior =
                $this->distribuirMembrosSemRepeticao($divisaoBase, $tamanhos);

            foreach ($divisaoAnterior as $idPessoa => $idDivisao) {
                $stmtAtualiza->execute([$idDivisao, $idPeriodo, $idPessoa]);
            }
        }
    }

    /*
     Redistribui os membros entre as divisões garantindo, por ordem de
     prioridade:
     1. nenhuma pessoa fique na mesma divisão do dia anterior;
     2. cada divisão receba exatamente a mesma quantidade de membros.
     Usa busca exaustiva (backtracking): primeiro tenta satisfazer as duas
     regras; se matematicamente impossível, mantém os tamanhos das divisões
     minimizando as repetições.
     */
    private function distribuirMembrosSemRepeticao(array $divisaoAnterior, array $tamanhos): array
    {
        $idsDivisoes = array_keys($tamanhos);

        $pessoas = array_keys($divisaoAnterior);

        /*
         Processa primeiro as pessoas mais restritas (com menos divisões
         possíveis), reduzindo o espaço de busca do backtracking.
         */
        usort($pessoas, function ($a, $b) use ($idsDivisoes, $divisaoAnterior) {
            $opcoesA = 0;
            $opcoesB = 0;
            foreach ($idsDivisoes as $idDivisao) {
                if ($idDivisao != $divisaoAnterior[$a]) {
                    $opcoesA++;
                }
                if ($idDivisao != $divisaoAnterior[$b]) {
                    $opcoesB++;
                }
            }
            return $opcoesA <=> $opcoesB;
        });

        //limite de tentativas para equipes muito grandes
        $limiteTentativas = 200000;

        /*
         Nível 1: todas as pessoas trocam de divisão e os tamanhos são
         preservados exatamente.
         */
        $visitados = 0;

        $busca = function (
            int $indice,
            array $capacidade,
            array $nova
        ) use (
            &$busca,
            $pessoas,
            $divisaoAnterior,
            $idsDivisoes,
            &$visitados,
            $limiteTentativas
        ): ?array {
            if ($indice >= count($pessoas)) {
                return $nova;
            }
            if (++$visitados > $limiteTentativas) {
                return null;
            }
            $idPessoa = $pessoas[$indice];

            $candidatas = [];

            foreach ($idsDivisoes as $idDivisao) {
                if (
                    $capacidade[$idDivisao] > 0 &&
                    $idDivisao != $divisaoAnterior[$idPessoa]
                ) {
                    $candidatas[] = $idDivisao;
                }
            }
            //divisões são embaralhadas para variar o rodízio entre dias
            shuffle($candidatas);

            /*
             Empata prioritando a divisão com mais vagas restantes, para
             equilibrar o consumo de capacidade ao longo da busca.
             */
            usort($candidatas, function ($a, $b) use ($capacidade) {
                return $capacidade[$b] <=> $capacidade[$a];
            });

            foreach ($candidatas as $idDivisao) {
                $nova[$idPessoa] = $idDivisao;
                $capacidade[$idDivisao]--;
                $resultado = $busca($indice + 1, $capacidade, $nova);
                if ($resultado !== null) {
                    return $resultado;
                }
                unset($nova[$idPessoa]);
                $capacidade[$idDivisao]++;
            }

            return null;
        };

        $resultado = $busca(0, $tamanhos, []);
        if ($resultado !== null) {
            return $resultado;
        }

        /*
         Nível 2 (regra 1 impossível): mantém os tamanhos exatos e busca a
         solução com o mínimo de pessoas repetindo a divisão anterior.
         */
        $melhor = null;
        $melhorRepeticoes = PHP_INT_MAX;
        $visitados = 0;

        $buscaComRepeticao = function (
            int $indice,
            array $capacidade,
            array $nova,
            int $repeticoes
        ) use (
            &$buscaComRepeticao,
            $pessoas,
            $divisaoAnterior,
            $idsDivisoes,
            &$melhor,
            &$melhorRepeticoes,
            &$visitados,
            $limiteTentativas
        ): void {
            if ($repeticoes >= $melhorRepeticoes) {
                return; // poda: já pior que a melhor solução conhecida
            }
            if ($indice >= count($pessoas)) {
                $melhor = $nova;
                $melhorRepeticoes = $repeticoes;
                return;
            }
            if (++$visitados > $limiteTentativas) {
                return;
            }
            $idPessoa = $pessoas[$indice];

            $candidatas = [];

            foreach ($idsDivisoes as $idDivisao) {
                if ($capacidade[$idDivisao] > 0) {
                    $candidatas[] = $idDivisao;
                }
            }

            shuffle($candidatas);

            /*
             Prefere divisões diferentes da anterior (regra 1) e, em
             empate, a divisão com mais vagas restantes.
             */
            usort($candidatas, function ($a, $b) use ($capacidade, $divisaoAnterior, $idPessoa) {
                $repeteA = ($a == $divisaoAnterior[$idPessoa]) ? 1 : 0;
                $repeteB = ($b == $divisaoAnterior[$idPessoa]) ? 1 : 0;
                return $repeteA <=> $repeteB ?: $capacidade[$b] <=> $capacidade[$a];
            });

            foreach ($candidatas as $idDivisao) {
                $nova[$idPessoa] = $idDivisao;
                $capacidade[$idDivisao]--;
                $buscaComRepeticao(
                    $indice + 1,
                    $capacidade,
                    $nova,
                    $repeticoes + ($idDivisao == $divisaoAnterior[$idPessoa] ? 1 : 0)
                );
                unset($nova[$idPessoa]);
                $capacidade[$idDivisao]++;
            }
        };

        $buscaComRepeticao(0, $tamanhos, [], 0);

        if ($melhor !== null) {
            return $melhor;
        }

        /*
         Último recurso (não deve ocorrer com tamanhos válidos): mantém
         a distribuição anterior.
         */
        return $divisaoAnterior;
    }   

    public function incluirAlocacao(AgendaAlocacao $alocacao)
    {
        $this->pdo->beginTransaction();
        try {
            $sql = "INSERT INTO agenda_alocacao (id_agenda, id_equipe, inicio, fim, lembrete, lembrete_enviado, intervalo, rodizio_divisao)
                    VALUES (:id_agenda, :id_equipe, :inicio, :fim, :lembrete, :lembrete_enviado, :intervalo, :rodizio_divisao)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_agenda',        $alocacao->getId_agenda(), PDO::PARAM_INT);
            $stmt->bindValue(':id_equipe',        $alocacao->getId_equipe(), PDO::PARAM_INT);
            $stmt->bindValue(':inicio',           $alocacao->getInicio());
            $stmt->bindValue(':fim',              $alocacao->getFim());
            $stmt->bindValue(':lembrete',         $alocacao->getLembrete());
            $stmt->bindValue(':lembrete_enviado', $alocacao->getLembrete_enviado(), PDO::PARAM_INT);
            $stmt->bindValue(':intervalo',        $alocacao->getIntervalo(), PDO::PARAM_INT);
            $stmt->bindValue(':rodizio_divisao',  $alocacao->getRodizio_divisao(), PDO::PARAM_INT);
            $stmt->execute();
            $idAlocacao = $this->pdo->lastInsertId();

            // 2. Prepara os dados para o Fatiamento (Busca horários e membros)
            $stmtEq = $this->pdo->prepare("SELECT inicio_turno, fim_turno FROM agenda_equipe WHERE id = ?");
            $stmtEq->execute([$alocacao->getId_equipe()]);
            $equipe = $stmtEq->fetch(PDO::FETCH_ASSOC);

            $stmtMembros = $this->pdo->prepare("SELECT id_pessoa, id_divisao FROM agenda_equipe_membro WHERE id_equipe = ? AND ativo = 1");
            $stmtMembros->execute([$alocacao->getId_equipe()]);
            $membrosBase = $stmtMembros->fetchAll(PDO::FETCH_ASSOC);

            $inicioDt = new DateTime($alocacao->getInicio());
            $fimDt    = new DateTime($alocacao->getFim());
            $step     = $alocacao->getIntervalo() > 0 ? $alocacao->getIntervalo() + 1 : 1;

            $sqlInPeriodo = "INSERT INTO agenda_alocacao_periodo (id_alocacao, data_inicio, data_fim) VALUES (?, ?, ?)";
            $stmtPeriodo  = $this->pdo->prepare($sqlInPeriodo);

            $sqlInEscala  = "INSERT INTO agenda_membro_periodo (id_periodo, id_pessoa, id_divisao) VALUES (?, ?, ?)";
            $stmtEscala   = $this->pdo->prepare($sqlInEscala);

            $current = clone $inicioDt;
            while ($current <= $fimDt) {
                $startDt = new DateTime($current->format('Y-m-d') . ' ' . $equipe['inicio_turno']);
                $endDt   = new DateTime($current->format('Y-m-d') . ' ' . $equipe['fim_turno']);
                
                if ($equipe['fim_turno'] <= $equipe['inicio_turno']) {
                    $endDt->modify('+1 day');
                }

                $stmtPeriodo->execute([$idAlocacao, $startDt->format('Y-m-d H:i:s'), $endDt->format('Y-m-d H:i:s')]);
                $idPeriodo = $this->pdo->lastInsertId();

                foreach ($membrosBase as $m) {
                    $stmtEscala->execute([$idPeriodo, $m['id_pessoa'], $m['id_divisao']]);
                }

                $current->modify('+' . $step . ' days');
            }
            if ($alocacao->getRodizio_divisao()) {
                $this->aplicarRodizioDivisoes($idAlocacao);
            }

            $this->pdo->commit();
            return $idAlocacao;

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function alterarAlocacao(AgendaAlocacao $alocacao)
    {
        $this->pdo->beginTransaction();
        try {
            $stmtCheck = $this->pdo->prepare("SELECT inicio, fim, intervalo, id_equipe, rodizio_divisao FROM agenda_alocacao WHERE id = ?");
            $stmtCheck->execute([$alocacao->getId()]);
            $old = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            if(!$old){
                throw new InvalidArgumentException('Alocação não encontrada', 404);
            }
            $regraMudou = (
                $old['inicio'] != $alocacao->getInicio() ||
                $old['fim'] != $alocacao->getFim() ||
                (int)$old['intervalo'] != $alocacao->getIntervalo() ||
                (int)$old['id_equipe'] != $alocacao->getId_equipe() ||
                (int)$old['rodizio_divisao'] != $alocacao->getRodizio_divisao()
            );

            // Atualiza a capa
            $sql = "UPDATE agenda_alocacao SET
                        id_agenda        = :id_agenda,
                        id_equipe        = :id_equipe,
                        inicio           = :inicio,
                        fim              = :fim,
                        lembrete         = :lembrete,
                        lembrete_enviado = :lembrete_enviado,
                        intervalo        = :intervalo,
                        rodizio_divisao  = :rodizio_divisao
                    WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_agenda',        $alocacao->getId_agenda(), PDO::PARAM_INT);
            $stmt->bindValue(':id_equipe',        $alocacao->getId_equipe(), PDO::PARAM_INT);
            $stmt->bindValue(':inicio',           $alocacao->getInicio());
            $stmt->bindValue(':fim',              $alocacao->getFim());
            $stmt->bindValue(':lembrete',         $alocacao->getLembrete());
            $stmt->bindValue(':lembrete_enviado', $alocacao->getLembrete_enviado(), PDO::PARAM_INT);
            $stmt->bindValue(':intervalo',        $alocacao->getIntervalo(), PDO::PARAM_INT);
            $stmt->bindValue(':rodizio_divisao',  $alocacao->getRodizio_divisao(), PDO::PARAM_INT);
            $stmt->bindValue(':id',               $alocacao->getId(), PDO::PARAM_INT);
            $stmt->execute();

            if ($regraMudou) {
                $stmtDel = $this->pdo->prepare("DELETE FROM agenda_alocacao_periodo WHERE id_alocacao = ?");
                $stmtDel->execute([$alocacao->getId()]);

                $stmtEq = $this->pdo->prepare("SELECT inicio_turno, fim_turno FROM agenda_equipe WHERE id = ?");
                $stmtEq->execute([$alocacao->getId_equipe()]);
                $equipe = $stmtEq->fetch(PDO::FETCH_ASSOC);

                $stmtMembros = $this->pdo->prepare("SELECT id_pessoa, id_divisao FROM agenda_equipe_membro WHERE id_equipe = ? AND ativo = 1");
                $stmtMembros->execute([$alocacao->getId_equipe()]);
                $membrosBase = $stmtMembros->fetchAll(PDO::FETCH_ASSOC);

                $inicioDt = new DateTime($alocacao->getInicio());
                $fimDt    = new DateTime($alocacao->getFim());
                $step     = $alocacao->getIntervalo() > 0 ? $alocacao->getIntervalo() + 1 : 1;

                $sqlInPeriodo = "INSERT INTO agenda_alocacao_periodo (id_alocacao, data_inicio, data_fim) VALUES (?, ?, ?)";
                $stmtPeriodo  = $this->pdo->prepare($sqlInPeriodo);

                $sqlInEscala  = "INSERT INTO agenda_membro_periodo (id_periodo, id_pessoa, id_divisao) VALUES (?, ?, ?)";
                $stmtEscala   = $this->pdo->prepare($sqlInEscala);

                $current = clone $inicioDt;
                while ($current <= $fimDt) {
                    $startDt = new DateTime($current->format('Y-m-d') . ' ' . $equipe['inicio_turno']);
                    $endDt   = new DateTime($current->format('Y-m-d') . ' ' . $equipe['fim_turno']);
                    if ($equipe['fim_turno'] <= $equipe['inicio_turno']) {
                        $endDt->modify('+1 day');
                    }

                    $stmtPeriodo->execute([$alocacao->getId(), $startDt->format('Y-m-d H:i:s'), $endDt->format('Y-m-d H:i:s')]);
                    $idPeriodo = $this->pdo->lastInsertId();

                    foreach ($membrosBase as $m) {
                        $stmtEscala->execute([$idPeriodo, $m['id_pessoa'], $m['id_divisao']]);
                    }

                    $current->modify('+' . $step . ' days');
                }
                if ($alocacao->getRodizio_divisao()) {
                    $this->aplicarRodizioDivisoes($alocacao->getId());
                }
            }

            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function marcarLembreteEnviado(int $idAlocacao)
    {
        $sql = "UPDATE agenda_alocacao SET lembrete_enviado = 1 WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $idAlocacao, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function listarTodasAlocacoes()
    {
        $sql = "SELECT al.id, DATE(al.inicio) AS start, DATE(al.fim) AS end, DATE(al.fim) AS fim_display,
                    al.lembrete, al.id_agenda, al.id_equipe, al.intervalo, al.rodizio_divisao,
                    e.inicio_turno, e.fim_turno,
                    a.descricao AS agenda, e.nome AS equipe, e.nome AS title
                FROM agenda_alocacao al
                INNER JOIN agenda a ON al.id_agenda = a.id
                INNER JOIN agenda_equipe e ON al.id_equipe = e.id
                ORDER BY al.inicio";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarAlocacaoPorId(int $id): array
    {
        $sql = "SELECT al.id, DATE(al.inicio) AS inicio, DATE(al.fim) AS fim, DATE(al.fim) AS fim_display,
                    al.lembrete, al.id_agenda, al.id_equipe, al.intervalo, al.rodizio_divisao,
                    e.inicio_turno, e.fim_turno,
                    a.descricao AS agenda, e.nome AS equipe, e.nome AS title
                FROM agenda_alocacao al INNER JOIN agenda a ON al.id_agenda = a.id INNER JOIN agenda_equipe e ON al.id_equipe = e.id WHERE al.id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function listarAlocacoesPorAgenda(int $idAgenda)
    {
        $sql = "SELECT p.id as id_periodo, p.data_inicio, p.data_fim,
                       al.id as id_alocacao, al.lembrete, al.id_agenda, al.id_equipe, al.intervalo,
                       al.inicio as inicio_raw, al.fim as fim_raw,
                       e.inicio_turno, e.fim_turno,
                       a.descricao AS agenda, e.nome AS equipe, e.nome AS title
                FROM agenda_alocacao_periodo p
                INNER JOIN agenda_alocacao al ON p.id_alocacao = al.id
                INNER JOIN agenda a ON al.id_agenda = a.id
                INNER JOIN agenda_equipe e ON al.id_equipe = e.id
                WHERE al.id_agenda = :id_agenda
                ORDER BY p.data_inicio";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_agenda', $idAgenda, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $events = [];
        foreach ($rows as $row) {
            $overnight = ($row['fim_turno'] <= $row['inicio_turno']);

            $events[] = [
                'id'              => $row['id_alocacao'], // ID da Capa para o Modal editar
                'id_periodo'      => $row['id_periodo'],  // Novo ID exato do dia
                'title'           => $row['title'],
                'start'           => str_replace(' ', 'T', $row['data_inicio']),
                'end'             => str_replace(' ', 'T', $row['data_fim']),
                'allDay'          => false,
                'fim_display'     => str_replace(' ', 'T', $row['data_fim']),
                'inicio_original' => $row['inicio_raw'],
                'fim_original'    => $row['fim_raw'],
                'inicio_turno'    => substr($row['inicio_turno'], 0, 5),
                'fim_turno'       => substr($row['fim_turno'], 0, 5),
                'overnight'       => $overnight,
                'lembrete'        => $row['lembrete'],
                'id_agenda'       => $row['id_agenda'],
                'id_equipe'       => $row['id_equipe'],
                'agenda'          => $row['agenda'],
                'equipe'          => $row['equipe'],
                'intervalo'       => $row['intervalo'],
            ];
        }
        return $events;
    }
    
    public function listarMembrosPorPeriodo(int $idPeriodo)
    {
        $sql = "SELECT m.id, m.id_divisao, d.nome AS nome_divisao, p.id_pessoa, p.nome, p.sobrenome,
                       CASE
                           WHEN f.id_pessoa IS NOT NULL THEN COALESCE(c.cargo, 'Funcionário')
                           WHEN v.id_pessoa IS NOT NULL THEN 'Voluntário'
                           WHEN a.pessoa_id_pessoa IS NOT NULL THEN 'Atendido'
                           ELSE NULL
                       END AS cargo
                FROM agenda_membro_periodo m
                INNER JOIN pessoa p ON m.id_pessoa = p.id_pessoa
                LEFT JOIN agenda_equipe_divisao d ON m.id_divisao = d.id
                LEFT JOIN funcionario f ON f.id_pessoa = p.id_pessoa
                LEFT JOIN cargo c ON c.id_cargo = f.id_cargo
                LEFT JOIN voluntario v ON v.id_pessoa = p.id_pessoa
                LEFT JOIN atendido a ON a.pessoa_id_pessoa = p.id_pessoa
                WHERE m.id_periodo = :id_periodo
                ORDER BY d.nome, p.nome";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_periodo', $idPeriodo, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function salvarDivisoesPeriodo(int $idPeriodo, array $membros)
    {
        $this->pdo->beginTransaction();
        try {
            $sql = "UPDATE agenda_membro_periodo 
                    SET id_divisao = :id_divisao 
                    WHERE id_periodo = :id_periodo AND id_pessoa = :id_pessoa";
            $stmt = $this->pdo->prepare($sql);

            foreach ($membros as $m) {
                $idDivisao = !empty($m['id_divisao']) ? (int)$m['id_divisao'] : null;

                $stmt->bindValue(':id_divisao', $idDivisao, PDO::PARAM_INT);
                $stmt->bindValue(':id_periodo', $idPeriodo, PDO::PARAM_INT);
                $stmt->bindValue(':id_pessoa',  (int)$m['id_pessoa'], PDO::PARAM_INT);
                $stmt->execute();
            }

            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    public function incluirMembroPeriodo(int $idPeriodo, int $idPessoa, ?int $idDivisao)
    {
        $check = $this->pdo->prepare("SELECT COUNT(*) FROM agenda_membro_periodo WHERE id_periodo = ? AND id_pessoa = ?");
        $check->execute([$idPeriodo, $idPessoa]);
        if ($check->fetchColumn() > 0) {
            throw new Exception('Esta pessoa já está escalada para este dia.', 409);
        }

        $sql = "INSERT INTO agenda_membro_periodo (id_periodo, id_pessoa, id_divisao) VALUES (?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$idPeriodo, $idPessoa, $idDivisao]);
    }

    public function excluirMembroPeriodo(int $idPeriodo, int $idPessoa)
    {
        $sql = "DELETE FROM agenda_membro_periodo WHERE id_periodo = ? AND id_pessoa = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$idPeriodo, $idPessoa]);
    }

    public function listarPeriodosPorAlocacao(int $idAlocacao)
    {
        $sql = "SELECT id as id_periodo, data_inicio, data_fim 
                FROM agenda_alocacao_periodo 
                WHERE id_alocacao = :id_alocacao 
                ORDER BY data_inicio";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_alocacao', $idAlocacao, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // -------------------------------------------------------
    // AGENDA EQUIPE
    // -------------------------------------------------------

    public function incluirEquipe(AgendaEquipe $equipe)
    {
        $sql = "INSERT INTO agenda_equipe (nome, id_status, descricao, id_agenda, inicio_turno, fim_turno)
                VALUES (:nome, :id_status, :descricao, :id_agenda, :inicio_turno, :fim_turno)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':nome',         $equipe->getNome());
        $stmt->bindValue(':id_status',    $equipe->getId_status(), PDO::PARAM_INT);
        $stmt->bindValue(':descricao',    $equipe->getDescricao());
        $stmt->bindValue(':id_agenda',    $equipe->getId_agenda(), PDO::PARAM_INT);
        $stmt->bindValue(':inicio_turno', $equipe->getInicio_turno());
        $stmt->bindValue(':fim_turno',    $equipe->getFim_turno());
        $stmt->execute();
        return $this->pdo->lastInsertId();
    }

    public function listarEquipes(?int $idAgenda = null)
    {
        $sql = "SELECT e.id, e.nome, e.descricao, e.id_agenda, e.id_status,
                       e.inicio_turno, e.fim_turno,
                       s.descricao as status, a.descricao as agenda_descricao
                FROM agenda_equipe e
                INNER JOIN agenda_equipe_status s ON e.id_status = s.id
                INNER JOIN agenda a ON e.id_agenda = a.id";
        if ($idAgenda !== null) {
            $sql .= " WHERE e.id_agenda = :id_agenda";
        }
        $stmt = $this->pdo->prepare($sql);
        if ($idAgenda !== null) {
            $stmt->bindValue(':id_agenda', $idAgenda, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarEquipePorId(int $id)
    {
        $sql = "SELECT e.id, e.nome, e.descricao, e.id_status, e.id_agenda,
                       e.inicio_turno, e.fim_turno, s.descricao as status
                FROM agenda_equipe e
                INNER JOIN agenda_equipe_status s ON e.id_status = s.id
                WHERE e.id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function alterarEquipe(AgendaEquipe $equipe)
    {
        $sql = "UPDATE agenda_equipe SET
                    nome         = :nome,
                    id_status    = :id_status,
                    descricao    = :descricao,
                    id_agenda    = :id_agenda,
                    inicio_turno = :inicio_turno,
                    fim_turno    = :fim_turno
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':nome',         $equipe->getNome());
        $stmt->bindValue(':id_status',    $equipe->getId_status(), PDO::PARAM_INT);
        $stmt->bindValue(':descricao',    $equipe->getDescricao());
        $stmt->bindValue(':id_agenda',    $equipe->getId_agenda(), PDO::PARAM_INT);
        $stmt->bindValue(':inicio_turno', $equipe->getInicio_turno());
        $stmt->bindValue(':fim_turno',    $equipe->getFim_turno());
        $stmt->bindValue(':id',           $equipe->getId(), PDO::PARAM_INT);
        $stmt->execute();
    }

   public function excluirEquipe(int $id)
    {
        $sqlMembros = "DELETE FROM agenda_equipe_membro WHERE id_equipe = :id";
        $stmtMembros = $this->pdo->prepare($sqlMembros);
        $stmtMembros->bindValue(':id', $id, PDO::PARAM_INT);
        $stmtMembros->execute();

        $sqlDivisao = "DELETE FROM agenda_equipe_divisao WHERE id_equipe = :id";
        $stmtDivisao = $this->pdo->prepare($sqlDivisao);
        $stmtDivisao->bindValue(':id', $id, PDO::PARAM_INT);
        $stmtDivisao->execute();

        $sqlAlocacoes = "DELETE FROM agenda_alocacao WHERE id_equipe = :id";
        $stmtAlocacoes = $this->pdo->prepare($sqlAlocacoes);
        $stmtAlocacoes->bindValue(':id', $id, PDO::PARAM_INT);
        $stmtAlocacoes->execute();

        $sqlEquipe = "DELETE FROM agenda_equipe WHERE id = :id";
        $stmtEquipe = $this->pdo->prepare($sqlEquipe);
        $stmtEquipe->bindValue(':id', $id, PDO::PARAM_INT);
        $stmtEquipe->execute();
    }

    public function listarEquipeStatus()
    {
        $sql = "SELECT id, descricao FROM agenda_equipe_status";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function incluirMembro(AgendaEquipeMembro $membro)
    {
        $this->pdo->beginTransaction();
        try {
            // 1. Inclui o membro globalmente na Equipe
            $sql = "INSERT INTO agenda_equipe_membro (id_equipe, id_divisao, id_pessoa, ativo)
                    VALUES (:id_equipe, :id_divisao, :id_pessoa, :ativo)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_equipe',  $membro->getId_equipe(), PDO::PARAM_INT);
            $stmt->bindValue(':id_divisao', $membro->getId_divisao(), PDO::PARAM_INT);
            $stmt->bindValue(':id_pessoa',  $membro->getId_pessoa(), PDO::PARAM_INT);
            $stmt->bindValue(':ativo',      1, PDO::PARAM_INT);
            $stmt->execute();
            $idMembro = $this->pdo->lastInsertId();

            $sqlPropaga = "INSERT IGNORE INTO agenda_membro_periodo (id_periodo, id_pessoa, id_divisao)
                           SELECT p.id, :id_pessoa, :id_divisao 
                           FROM agenda_alocacao_periodo p
                           INNER JOIN agenda_alocacao a ON p.id_alocacao = a.id
                           WHERE a.id_equipe = :id_equipe";
            $stmtPropaga = $this->pdo->prepare($sqlPropaga);
            $stmtPropaga->bindValue(':id_pessoa',  $membro->getId_pessoa(), PDO::PARAM_INT);
            $stmtPropaga->bindValue(':id_divisao', $membro->getId_divisao(), PDO::PARAM_INT);
            $stmtPropaga->bindValue(':id_equipe',  $membro->getId_equipe(), PDO::PARAM_INT);
            $stmtPropaga->execute();

            $this->pdo->commit();
            return $idMembro;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // Lista apenas membros ativos da equipe
    public function listarMembrosPorEquipe(int $idEquipe)
    {
        $sql = "SELECT m.id, m.id_divisao, d.nome AS nome_divisao, p.nome, p.sobrenome, m.ativo,
                       e.inicio_turno, e.fim_turno,
                       CASE
                           WHEN f.id_pessoa IS NOT NULL THEN COALESCE(c.cargo, 'Funcionário')
                           WHEN v.id_pessoa IS NOT NULL THEN 'Voluntário'
                           WHEN a.pessoa_id_pessoa IS NOT NULL THEN 'Atendido'
                           ELSE NULL
                       END AS cargo
                FROM agenda_equipe_membro m
                INNER JOIN pessoa p ON m.id_pessoa = p.id_pessoa
                INNER JOIN agenda_equipe e ON m.id_equipe = e.id
                LEFT JOIN agenda_equipe_divisao d ON m.id_divisao = d.id
                LEFT JOIN funcionario f ON f.id_pessoa = p.id_pessoa
                LEFT JOIN cargo c ON c.id_cargo = f.id_cargo
                LEFT JOIN voluntario v ON v.id_pessoa = p.id_pessoa
                LEFT JOIN atendido a ON a.pessoa_id_pessoa = p.id_pessoa
                WHERE m.id_equipe = :id_equipe
                AND m.ativo = 1
                ORDER BY d.nome, p.nome";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_equipe', $idEquipe, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarMembrosParaPeriodos(int $idAgenda, int $mes, int $ano): array
    {
        $sql = "SELECT mp.id_periodo, mp.id_divisao, d.nome AS nome_divisao, p.nome
                FROM agenda_membro_periodo mp
                INNER JOIN agenda_alocacao_periodo per ON mp.id_periodo = per.id
                INNER JOIN agenda_alocacao al ON per.id_alocacao = al.id
                INNER JOIN pessoa p ON mp.id_pessoa = p.id_pessoa
                LEFT JOIN agenda_equipe_divisao d ON mp.id_divisao = d.id
                WHERE al.id_agenda = :id_agenda
                  AND MONTH(per.data_inicio) = :mes
                  AND YEAR(per.data_inicio) = :ano
                ORDER BY mp.id_periodo, d.nome, p.nome";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_agenda', $idAgenda, PDO::PARAM_INT);
        $stmt->bindValue(':mes',       $mes,       PDO::PARAM_INT);
        $stmt->bindValue(':ano',       $ano,       PDO::PARAM_INT);
        $stmt->execute();

        $grouped = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $grouped[(int)$row['id_periodo']][] = $row;
        }
        return $grouped;
    }

    // Lista membros do turno de hoje (horário vem da equipe)
    public function listarMembrosDeTurnoHoje(int $idEquipe)
    {
        $sql = "SELECT m.id, p.nome, p.sobrenome, e.inicio_turno, e.fim_turno
                FROM agenda_equipe_membro m
                INNER JOIN pessoa p ON m.id_pessoa = p.id_pessoa
                INNER JOIN agenda_equipe e ON m.id_equipe = e.id
                WHERE m.id_equipe = :id_equipe
                AND m.ativo = 1
                AND e.inicio_turno <= CURTIME()
                AND (e.fim_turno IS NULL OR e.fim_turno >= CURTIME())";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_equipe', $idEquipe, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lista histórico completo
    public function listarHistoricoMembrosPorEquipe(int $idEquipe)
    {
        $sql = "SELECT m.id, p.nome, p.sobrenome, e.inicio_turno, e.fim_turno, m.ativo
                FROM agenda_equipe_membro m
                INNER JOIN pessoa p ON m.id_pessoa = p.id_pessoa
                INNER JOIN agenda_equipe e ON m.id_equipe = e.id
                WHERE m.id_equipe = :id_equipe";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_equipe', $idEquipe, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function inativarMembro(int $id)
    {
        $this->pdo->beginTransaction();
        try {
            $stmtBusca = $this->pdo->prepare("SELECT id_equipe, id_pessoa FROM agenda_equipe_membro WHERE id = :id");
            $stmtBusca->execute([':id' => $id]);
            $dados = $stmtBusca->fetch(PDO::FETCH_ASSOC);

            $sql = "UPDATE agenda_equipe_membro SET ativo = 0 WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            if ($dados) {
                $sqlRemove = "DELETE mp FROM agenda_membro_periodo mp 
                              INNER JOIN agenda_alocacao_periodo p ON mp.id_periodo = p.id 
                              INNER JOIN agenda_alocacao a ON p.id_alocacao = a.id 
                              WHERE a.id_equipe = :id_equipe AND mp.id_pessoa = :id_pessoa";
                $stmtRemove = $this->pdo->prepare($sqlRemove);
                $stmtRemove->execute([
                    ':id_equipe' => $dados['id_equipe'],
                    ':id_pessoa' => $dados['id_pessoa']
                ]);
            }

            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function reativarMembro(int $id)
    {
        $this->pdo->beginTransaction();
        try {
            $sql = "UPDATE agenda_equipe_membro SET ativo = 1 WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            $stmtBusca = $this->pdo->prepare("SELECT id_equipe, id_pessoa, id_divisao FROM agenda_equipe_membro WHERE id = :id");
            $stmtBusca->execute([':id' => $id]);
            $dados = $stmtBusca->fetch(PDO::FETCH_ASSOC);

            if ($dados) {
                $sqlPropaga = "INSERT IGNORE INTO agenda_membro_periodo (id_periodo, id_pessoa, id_divisao)
                               SELECT p.id, :id_pessoa, :id_divisao 
                               FROM agenda_alocacao_periodo p
                               INNER JOIN agenda_alocacao a ON p.id_alocacao = a.id
                               WHERE a.id_equipe = :id_equipe";
                $stmtPropaga = $this->pdo->prepare($sqlPropaga);
                $stmtPropaga->execute([
                    ':id_pessoa'  => $dados['id_pessoa'],
                    ':id_divisao' => $dados['id_divisao'],
                    ':id_equipe'  => $dados['id_equipe']
                ]);
            }

            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    public function listarTodosMembrosAtivos()  
    {
        $sql = "SELECT m.id, m.id_equipe, d.nome AS nome_divisao, e.inicio_turno, e.fim_turno,
                       CONCAT(p.nome, ' ', COALESCE(p.sobrenome, '')) AS nome_completo,
                       CASE
                           WHEN f.id_pessoa IS NOT NULL THEN COALESCE(c.cargo, 'Funcionário')
                           WHEN v.id_pessoa IS NOT NULL THEN 'Voluntário'
                           WHEN a.pessoa_id_pessoa IS NOT NULL THEN 'Atendido'
                           ELSE NULL
                       END AS cargo
                FROM agenda_equipe_membro m
                INNER JOIN pessoa p ON m.id_pessoa = p.id_pessoa
                INNER JOIN agenda_equipe e ON m.id_equipe = e.id
                LEFT JOIN agenda_equipe_divisao d ON m.id_divisao = d.id
                LEFT JOIN funcionario f ON f.id_pessoa = p.id_pessoa
                LEFT JOIN cargo c ON c.id_cargo = f.id_cargo
                LEFT JOIN voluntario v ON v.id_pessoa = p.id_pessoa
                LEFT JOIN atendido a ON a.pessoa_id_pessoa = p.id_pessoa
                WHERE m.ativo = 1
                ORDER BY m.id_equipe, d.nome, p.nome";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function excluirMembro(int $id)
    {
        $this->pdo->beginTransaction();
        try {
            $stmtBusca = $this->pdo->prepare("SELECT id_equipe, id_pessoa FROM agenda_equipe_membro WHERE id = :id");
            $stmtBusca->execute([':id' => $id]);
            $dados = $stmtBusca->fetch(PDO::FETCH_ASSOC);

            if ($dados) {
                $sqlRemove = "DELETE mp FROM agenda_membro_periodo mp 
                              INNER JOIN agenda_alocacao_periodo p ON mp.id_periodo = p.id 
                              INNER JOIN agenda_alocacao a ON p.id_alocacao = a.id 
                              WHERE a.id_equipe = :id_equipe AND mp.id_pessoa = :id_pessoa";
                $stmtRemove = $this->pdo->prepare($sqlRemove);
                $stmtRemove->execute([
                    ':id_equipe' => $dados['id_equipe'],
                    ':id_pessoa' => $dados['id_pessoa']
                ]);
            }

            $sql = "DELETE FROM agenda_equipe_membro WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function excluirAlocacao(int $id)
    {
        $sql = "DELETE FROM agenda_alocacao WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function salvarLembrete(int $id, ?string $lembrete)
    {
        $sql = "UPDATE agenda_alocacao SET lembrete = :lembrete WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':lembrete', $lembrete);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function listarCargos()
    {
        $sql = "SELECT DISTINCT
                       CASE
                           WHEN f.id_pessoa IS NOT NULL THEN COALESCE(c.cargo, 'Funcionário')
                           WHEN v.id_pessoa IS NOT NULL THEN 'Voluntário'
                           WHEN a.pessoa_id_pessoa IS NOT NULL THEN 'Atendido'
                           ELSE NULL
                       END AS cargo
                FROM pessoa p
                LEFT JOIN funcionario f ON f.id_pessoa = p.id_pessoa
                LEFT JOIN cargo c ON c.id_cargo = f.id_cargo
                LEFT JOIN voluntario v ON v.id_pessoa = p.id_pessoa
                LEFT JOIN atendido a ON a.pessoa_id_pessoa = p.id_pessoa
                WHERE p.nome IS NOT NULL
                HAVING cargo IS NOT NULL
                ORDER BY cargo";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'cargo');
    }

    public function listarPessoas(?int $idEquipe = null)
    {
        $sql = "SELECT p.id_pessoa,
                       CONCAT_WS(' ', p.nome, p.sobrenome) AS nome_completo,
                       CASE
                           WHEN f.id_pessoa IS NOT NULL THEN COALESCE(c.cargo, 'Funcionário')
                           WHEN v.id_pessoa IS NOT NULL THEN 'Voluntário'
                           WHEN a.pessoa_id_pessoa IS NOT NULL THEN 'Atendido'
                           ELSE NULL
                       END AS cargo
                FROM pessoa p
                LEFT JOIN funcionario f ON f.id_pessoa = p.id_pessoa
                LEFT JOIN cargo c ON c.id_cargo = f.id_cargo
                LEFT JOIN voluntario v ON v.id_pessoa = p.id_pessoa
                LEFT JOIN atendido a ON a.pessoa_id_pessoa = p.id_pessoa
                WHERE p.nome IS NOT NULL";
        if ($idEquipe) {
            $sql .= " AND p.id_pessoa NOT IN (
                          SELECT id_pessoa FROM agenda_equipe_membro
                          WHERE id_equipe = :id_equipe AND ativo = 1
                      )";
        }
        $sql .= " ORDER BY p.nome, p.sobrenome";
        $stmt = $this->pdo->prepare($sql);
        if ($idEquipe) $stmt->bindValue(':id_equipe', $idEquipe, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function obterLogo()
    {
        $sql  = "SELECT imagem.imagem, imagem.tipo
                 FROM imagem, campo_imagem, tabela_imagem_campo
                 WHERE campo_imagem.id_campo = tabela_imagem_campo.id_campo
                   AND imagem.id_imagem = tabela_imagem_campo.id_imagem
                   AND campo_imagem.nome_campo = 'Logo'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // -------------------------------------------------------
    // AGENDA EQUIPE DIVISAO
    // -------------------------------------------------------

    public function incluirDivisao(AgendaEquipeDivisao $divisao)
    {
        $sql = "INSERT INTO agenda_equipe_divisao (id_equipe, nome, ativo)
                VALUES (:id_equipe, :nome, :ativo)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_equipe', $divisao->getId_equipe(), PDO::PARAM_INT);
        $stmt->bindValue(':nome',      $divisao->getNome());
        $stmt->bindValue(':ativo',     1, PDO::PARAM_INT);
        $stmt->execute();
        return $this->pdo->lastInsertId();
    }

    public function listarDivisoesPorEquipe(int $idEquipe)
    {
        $sql = "SELECT d.id, d.nome, d.ativo
                FROM agenda_equipe_divisao d
                WHERE d.id_equipe = :id_equipe
                ORDER BY d.nome";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_equipe', $idEquipe, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarDivisaoPorId(int $id)
    {
        $sql = "SELECT d.id, d.id_equipe, d.nome, d.ativo
                FROM agenda_equipe_divisao d
                WHERE d.id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function listarMembrosPorDivisao(int $idDivisao)
    {
        $sql = "SELECT m.id, p.nome, p.sobrenome, m.ativo
                FROM agenda_equipe_membro m
                INNER JOIN pessoa p ON m.id_pessoa = p.id_pessoa
                WHERE m.id_divisao = :id_divisao
                AND m.ativo = 1
                ORDER BY p.nome";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_divisao', $idDivisao, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function alterarDivisao(AgendaEquipeDivisao $divisao)
    {
        $sql = "UPDATE agenda_equipe_divisao SET
                    nome  = :nome,
                    ativo = :ativo
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':nome',  $divisao->getNome());
        $stmt->bindValue(':ativo', $divisao->getAtivo(), PDO::PARAM_INT);
        $stmt->bindValue(':id',    $divisao->getId(), PDO::PARAM_INT);
        $stmt->execute();
    }

    public function excluirDivisao(int $id)
    {
        // Desvincula membros da divisão antes de excluir
        $sql = "UPDATE agenda_equipe_membro SET id_divisao = NULL WHERE id_divisao = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $sql = "DELETE FROM agenda_equipe_divisao WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function atribuirDivisaoMembro(int $idMembro, ?int $idDivisao)
    {
        $this->pdo->beginTransaction();
        try {
            $sql = "UPDATE agenda_equipe_membro SET id_divisao = :id_divisao WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_divisao', $idDivisao, PDO::PARAM_INT);
            $stmt->bindValue(':id',         $idMembro,  PDO::PARAM_INT);
            $stmt->execute();

            $stmtBusca = $this->pdo->prepare("SELECT id_equipe, id_pessoa FROM agenda_equipe_membro WHERE id = :id");
            $stmtBusca->execute([':id' => $idMembro]);
            $dados = $stmtBusca->fetch(PDO::FETCH_ASSOC);

            if ($dados) {
                $sqlPropaga = "UPDATE agenda_membro_periodo mp 
                               INNER JOIN agenda_alocacao_periodo p ON mp.id_periodo = p.id 
                               INNER JOIN agenda_alocacao a ON p.id_alocacao = a.id 
                               SET mp.id_divisao = :id_divisao 
                               WHERE a.id_equipe = :id_equipe AND mp.id_pessoa = :id_pessoa";
                $stmtPropaga = $this->pdo->prepare($sqlPropaga);
                $stmtPropaga->execute([
                    ':id_divisao' => $idDivisao,
                    ':id_equipe'  => $dados['id_equipe'],
                    ':id_pessoa'  => $dados['id_pessoa']
                ]);
            }

            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}