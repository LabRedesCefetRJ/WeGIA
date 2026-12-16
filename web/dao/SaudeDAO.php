<?php

$config_path = "config.php";
if (file_exists($config_path)) {
    require_once($config_path);
} else {
    while (true) {
        $config_path = "../" . $config_path;
        if (file_exists($config_path)) break;
    }
    require_once($config_path);
}
require_once ROOT . "/dao/Conexao.php";
require_once ROOT . "/classes/Saude.php";
require_once ROOT . "/classes/Util.php";
require_once ROOT . "/Functions/funcoes.php";

class SaudeDAO
{
    private PDO $pdo;

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Conexao::connect();
    }

    public function incluir($saude)
    {
        $sql = "INSERT INTO saude_fichamedica(id_pessoa) VALUES (:idPessoa)"; //continuar daqui...

        $stmt = $this->pdo->prepare($sql);

        $idPessoa = $saude->getIdPessoa();
        $stmt->bindParam(':idPessoa', $idPessoa);

        $stmt->execute();
    }

    /**
     * Resolve o id_funcionario a partir do id_pessoa do usuário logado.
     */
    public function obterIdFuncionarioPorPessoaId(int $idPessoa): ?int
    {
        $stmt = $this->pdo->prepare("SELECT id_funcionario FROM funcionario WHERE id_pessoa = :id_pessoa LIMIT 1");
        $stmt->bindValue(':id_pessoa', $idPessoa, PDO::PARAM_INT);
        $stmt->execute();

        $idFuncionario = $stmt->fetchColumn();

        return $idFuncionario ? (int)$idFuncionario : null;
    }

    /**
     * Insere um atendimento interno vazio vinculado à ficha médica e retorna o id_atendimento gerado.
     */
    public function incluirAtendimentoVazio(int $idFichaMedica, int $idFuncionario): int
    {
        // Medico padrão (primeiro cadastrado) - atendimento usado apenas para
        // vincular medicações de uso anterior à entrada do paciente.
        // O id 0 = "Sem médico definido" é válido.
        $idMedico = $this->pdo->query("SELECT id_medico FROM saude_medicos ORDER BY id_medico LIMIT 1")->fetchColumn();

        if ($idMedico === false || $idMedico === null) {
            throw new RuntimeException('Nenhum médico cadastrado no sistema.', 422);
        }

        $idMedico = (int)$idMedico;

        $sql = "INSERT INTO saude_atendimento (id_fichamedica, id_funcionario, id_medico, data_atendimento, data_registro, descricao)
                VALUES (:id_fichamedica, :id_funcionario, :id_medico, :data_atendimento, :data_registro, :descricao)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_fichamedica', $idFichaMedica, PDO::PARAM_INT);
        $stmt->bindValue(':id_funcionario', $idFuncionario, PDO::PARAM_INT);
        $stmt->bindValue(':id_medico', $idMedico, PDO::PARAM_INT);
        $stmt->bindValue(':data_atendimento', date('Y-m-d'));
        $stmt->bindValue(':data_registro', date('Y-m-d'));
        $stmt->bindValue(':descricao', 'Medicações de uso anterior à entrada na instituição');
        $stmt->execute();

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Cadastra uma medicação de uso anterior à entrada na instituição
     */
    public function incluirMedicacaoUsoAnterior(
        int $idAtendimento,
        int $idTipoMedicacao,
        string $medicamento,
        string $dosagem,
        string $duracao,
        ?int $idTipoUso,
        ?string $dataTermino,
        array $horarios
    ): int {
        $sql = "INSERT INTO saude_medicacao
                    (id_atendimento, id_tipo_medicacao, medicamento, dosagem, duracao, id_tipo_uso, data_termino_medicacao, saude_medicacao_status_idsaude_medicacao_status)
                VALUES
                    (:id_atendimento, :id_tipo_medicacao, :medicamento, :dosagem, :duracao, :id_tipo_uso, :data_termino, 1)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_atendimento', $idAtendimento, PDO::PARAM_INT);
        $stmt->bindValue(':id_tipo_medicacao', $idTipoMedicacao, PDO::PARAM_INT);
        $stmt->bindValue(':medicamento', $medicamento);
        $stmt->bindValue(':dosagem', $dosagem);
        $stmt->bindValue(':duracao', $duracao !== '' ? $duracao : null);
        $stmt->bindValue(':id_tipo_uso', $idTipoUso, $idTipoUso !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':data_termino', $dataTermino !== null && $dataTermino !== '' ? $dataTermino . ' 00:00:00' : null);
        $stmt->execute();

        $idMedicacao = (int)$this->pdo->lastInsertId();

        if ($idMedicacao < 1) {
            throw new RuntimeException('Não foi possível obter o ID da medicação cadastrada.', 500);
        }

        if (!empty($horarios)) {
            $stmtHorario = $this->pdo->prepare(
                "INSERT INTO saude_medicacao_horario (id_medicacao, horario) VALUES (:id_medicacao, :horario)"
            );

            foreach ($horarios as $horario) {
                $horario = trim((string)$horario);
                if ($horario !== '') {
                    $stmtHorario->execute([':id_medicacao' => $idMedicacao, ':horario' => $horario]);
                }
            }
        }

        return $idMedicacao;
    }

    public function alterarImagem($id_fichamedica, $imagem)
    {
        $imagem = base64_encode($imagem);
        try {
            $id_pessoa = (($this->pdo->query("SELECT id_pessoa FROM saude_fichamedica WHERE id_fichamedica=$id_fichamedica"))->fetch(PDO::FETCH_ASSOC))["id_pessoa"];

            $sql = "UPDATE pessoa SET imagem = :imagem WHERE id_pessoa = :id_pessoa;";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_pessoa', $id_pessoa);
            $stmt->bindValue(':imagem', $imagem);
            $stmt->execute();
        } catch (PDOException $e) {
            echo 'Error: <b>  na tabela pessoa = ' . $sql . '</b> <br /><br />' . $e->getMessage();
        }
    }

    public function obterIdAtendidoPorFichaMedica(int $idFichaMedica): ?int
    {
        $sql = "SELECT a.idatendido FROM atendido a JOIN saude_fichamedica sf ON (a.pessoa_id_pessoa = sf.id_pessoa) WHERE sf.id_fichamedica = :idFichaMedica LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':idFichaMedica', $idFichaMedica, PDO::PARAM_INT);
        $stmt->execute();

        $idAtendido = $stmt->fetchColumn();
        return $idAtendido ? (int)$idAtendido : null;
    }

    public function alterar($saude)
    { 
        try {
            $sql = 'update pessoa as p inner join saude_fichamedica as sf on p.id_pessoa=sf.id_pessoa set p.imagem=:imagem where sf.id_pessoa=:id_pessoa';

            $sql = str_replace("'", "\'", $sql);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        } catch (PDOException $e) {
            echo 'Error: <b>  na tabela pessoas = ' . $sql . '</b> <br /><br />' . $e->getMessage();
        }
    }


    public function listarTodos()
    {

        try {
            $pacientes = array();
            $consulta = $this->pdo->query("SELECT s.id_fichamedica, p.imagem, p.nome, p.sobrenome 
                FROM pessoa p 
                INNER JOIN saude_fichamedica s ON s.id_pessoa = p.id_pessoa 
                LEFT JOIN atendido a ON a.pessoa_id_pessoa = p.id_pessoa 
                LEFT JOIN funcionario f ON f.id_pessoa = p.id_pessoa
                WHERE 
                (a.atendido_status_idatendido_status IS NULL OR a.atendido_status_idatendido_status != 2)
                AND (f.id_situacao IS NULL OR f.id_situacao != 2);
            ");
            $x = 0;
            while ($linha = $consulta->fetch(PDO::FETCH_ASSOC)) {

                $pacientes[$x] = array('id_fichamedica' => $linha['id_fichamedica'], 'imagem' => $linha['imagem'], 'nome' => $linha['nome'], 'sobrenome' => $linha['sobrenome']);
                $x++;
            }
        } catch (PDOException $e) {
            echo 'Error:' . $e->getMessage();
        }
        return json_encode($pacientes);
    }

    public function listar($id)
    {
        $sql = "SELECT p.nome, p.sobrenome, p.imagem, p.sexo, p.data_nascimento, p.tipo_sanguineo, p.cns
        FROM pessoa p
        JOIN saude_fichamedica sf ON p.id_pessoa = sf.id_pessoa
        WHERE sf.id_fichamedica=:id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $id);

        $stmt->execute();
        $paciente = array();
        while ($linha = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $paciente[] = array(
                'nome' => $linha['nome'],
                'imagem' => $linha['imagem'],
                'sobrenome' => $linha['sobrenome'],
                'sexo' => $linha['sexo'],
                'data_nascimento' => $linha['data_nascimento'],
                'tipo_sanguineo' => $linha['tipo_sanguineo'],
                'cns' => $linha['cns']
            );
        }
        return json_encode($paciente);
    }

    public function listarDadosPaciente($id)
    {
        $sql = "SELECT p.nome,p.sobrenome,p.sexo,p.data_nascimento,p.tipo_sanguineo,p.cns
                FROM pessoa p JOIN saude_fichamedica sf ON p.id_pessoa = sf.id_pessoa
                WHERE sf.id_fichamedica = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function alterarInfPessoal($paciente)
    {
        $sql = 'update pessoa as p inner join saude_fichamedica as s on p.id_pessoa=s.id_pessoa set tipo_sanguineo=:tipo_sanguineo where id_fichamedica=:id_fichamedica';

        $sql = str_replace("'", "\'", $sql);
        $stmt = $this->pdo->prepare($sql);
        $id_fichamedica = $paciente->getId_pessoa();
        $tipoSanguineo = $paciente->getTipoSanguineo();
        $stmt->bindParam(':id_fichamedica', $id_fichamedica);
        $stmt->bindParam(':tipo_sanguineo', $tipoSanguineo);
        $stmt->execute();
    }

    public function adicionarProntuarioAoHistorico($idFicha, $idPaciente)
    {
        $sql2 = "INSERT INTO saude_fichamedica_historico (id_pessoa, data) VALUES (:idPessoa, :data)";

        Util::definirFusoHorario();
        $data = date('Y-m-d H:i:s');

        $this->pdo->beginTransaction();
        $stmt2 = $this->pdo->prepare($sql2);
        $stmt2->bindParam(':idPessoa', $idPaciente);
        $stmt2->bindParam(':data', $data);
        $stmt2->execute();

        $ultimoID = $this->pdo->lastInsertId();

        if ($this->insercaoDescricaoHistoricoEmCadeia($idFicha, $ultimoID)) {
            $this->pdo->commit();
        } else {
            $this->pdo->rollBack();
        }
    }

    public function insercaoDescricaoHistoricoEmCadeia($idFicha, $idFichaHistorico)
    {
        $sql1 = "SELECT descricao from saude_fichamedica_descricoes WHERE id_fichamedica=:idFicha";
        $sql2 = "INSERT INTO saude_fichamedica_historico_descricoes (id_fichamedica_historico, descricao) VALUES (:idFichaHistorico, :descricao)";
        try {
            $stmt1 = $this->pdo->prepare($sql1);
            $stmt1->bindParam(':idFicha', $idFicha);
            $stmt1->execute();

            $descricoes = $stmt1->fetchAll(PDO::FETCH_ASSOC);
            $stmt2 = $this->pdo->prepare($sql2);

            foreach ($descricoes as $descricao) {
                $texto = $descricao['descricao'];
                $stmt2->bindParam(":idFichaHistorico", $idFichaHistorico);
                $stmt2->bindParam(":descricao", $texto);
                $stmt2->execute();
            }
            return true;
        } catch (PDOException $e) {
            echo $e->getMessage();
            return false;
        }
    }

    public function listarProntuariosDoHistorico($idPaciente)
    {
        $sql = 'SELECT id_fichamedica_historico as idHistorico, data FROM saude_fichamedica_historico WHERE id_pessoa=:idPaciente ORDER BY data DESC, id_fichamedica_historico DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':idPaciente', $idPaciente);
        $stmt->execute();

        $prontuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $prontuarios;
    }

    public function listarDescricoesHistoricoPorId($idHistorico)
    {
        $sql = 'SELECT descricao FROM saude_fichamedica_historico_descricoes WHERE id_fichamedica_historico=:idHistorico';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':idHistorico', $idHistorico);
        $stmt->execute();

        $descricoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $descricoes;
    }

    public function listarDocumentosDownloadPorFichaMedica(int $idFichaMedica): array
    {
        $stmtIdPessoa = $this->pdo->prepare("SELECT id_pessoa FROM saude_fichamedica WHERE id_fichamedica = :idFichaMedica");
        $stmtIdPessoa->bindValue(':idFichaMedica', $idFichaMedica, PDO::PARAM_INT);
        $stmtIdPessoa->execute();
        $pessoaData = $stmtIdPessoa->fetch(PDO::FETCH_ASSOC);

        if (!$pessoaData || empty($pessoaData['id_pessoa'])) {
            throw new RuntimeException('Ficha médica não encontrada', 404);
        }

        $idPessoa = (int)$pessoaData['id_pessoa'];

        $stmtCheckFuncionario = $this->pdo->prepare("SELECT id_funcionario FROM funcionario WHERE id_pessoa = :idPessoa LIMIT 1");
        $stmtCheckFuncionario->bindValue(':idPessoa', $idPessoa, PDO::PARAM_INT);
        $stmtCheckFuncionario->execute();
        $funcionarioData = $stmtCheckFuncionario->fetch(PDO::FETCH_ASSOC);

        if ($funcionarioData && !empty($funcionarioData['id_funcionario'])) {
            return $this->buscarDocumentosFuncionario((int)$funcionarioData['id_funcionario']);
        }

        return $this->buscarDocumentosAtendido($idPessoa);
    }

    private function buscarDocumentosFuncionario(int $idFuncionario): array
    {
        $sqlFuncionarioDocs = "SELECT fd.id_fundocs AS id, fd.id_docfuncional AS tipo_doc
                               FROM funcionario_docs fd
                               WHERE fd.id_funcionario = :idFuncionario
                               AND fd.id_docfuncional IN (1, 2, 9)
                               ORDER BY fd.id_docfuncional ASC";
        $stmtFuncionarioDocs = $this->pdo->prepare($sqlFuncionarioDocs);
        $stmtFuncionarioDocs->bindValue(':idFuncionario', $idFuncionario, PDO::PARAM_INT);
        $stmtFuncionarioDocs->execute();
        $funcionarioDocResultados = $stmtFuncionarioDocs->fetchAll(PDO::FETCH_ASSOC);

        $mapeamento = [1 => 1, 2 => 2, 9 => 3];
        $documentosDownload = [];

        foreach ($funcionarioDocResultados as $documento) {
            $tipoDoc = (int)$documento['tipo_doc'];
            $tipoMapeado = $mapeamento[$tipoDoc] ?? $tipoDoc;

            $documentosDownload[$tipoMapeado] = [
                'id' => (int)$documento['id'],
                'endpoint' => '../funcionario/documento_download.php',
                'tipo' => 'funcionario'
            ];
        }

        return $documentosDownload;
    }

    private function buscarDocumentosAtendido(int $idPessoa): array
    {
        $sqlAtendidoDocs = "SELECT ad.id_pessoa_arquivo AS id,
                                   ada.idatendido_docs_atendidos AS tipo_doc
                            FROM atendido_documentacao ad
                            JOIN atendido_docs_atendidos ada
                              ON ad.atendido_docs_atendidos_idatendido_docs_atendidos = ada.idatendido_docs_atendidos
                            JOIN atendido a ON ad.atendido_idatendido = a.idatendido
                            JOIN pessoa p ON a.pessoa_id_pessoa = p.id_pessoa
                            WHERE p.id_pessoa = :idPessoa
                              AND ada.idatendido_docs_atendidos IN (1, 2, 3, 5)
                            ORDER BY ada.idatendido_docs_atendidos ASC";
        $stmtAtendidoDocs = $this->pdo->prepare($sqlAtendidoDocs);
        $stmtAtendidoDocs->bindValue(':idPessoa', $idPessoa, PDO::PARAM_INT);
        $stmtAtendidoDocs->execute();
        $atendidoDocResultados = $stmtAtendidoDocs->fetchAll(PDO::FETCH_ASSOC);

        $documentosDownload = [];
        foreach ($atendidoDocResultados as $documento) {
            $tipoDoc = (int)$documento['tipo_doc'];
            $documentosDownload[$tipoDoc] = [
                'id' => (int)$documento['id'],
                'endpoint' => '../atendido/documento_download.php',
                'tipo' => 'atendido'
            ];
        }

        return $documentosDownload;
    }
    public function listarDescricoesProntuario($idFichaMedica)
    {
        $sql = "SELECT descricao FROM saude_fichamedica_descricoes WHERE id_fichamedica = :idFichaMedica";
        $stmt = $this->pdo->prepare($sql);

        $stmt->bindValue(':idFichaMedica', $idFichaMedica, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }
    

    public function listarTipoMedicacao()
    {
        $sql = "SELECT id_tipo_medicacao, descricao FROM saude_medicacao_tipo_medicacao WHERE id_tipo_medicacao>0";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarTipoUsoMedicacao()
    {
        $sql = "SELECT id_tipo_uso, descricao FROM saude_medicacao_tipo_uso";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}