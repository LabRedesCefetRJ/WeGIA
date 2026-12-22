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
require_once ROOT . "/classes/Atendido.php";
require_once ROOT . "/Functions/funcoes.php";
require_once ROOT . "/classes/Util.php";
require_once ROOT . "/dao/PaArquivoDAO.php";

class AtendidoDAO
{
   private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        isset($pdo) ? $this->pdo = $pdo : $this->pdo = Conexao::connect();
    }
  
    public function obterPessoaIdPorFichaMedica(int $idFichaMedica): ?int
    {
        $pdo = Conexao::connect();
        $stmt = $pdo->prepare("SELECT id_pessoa FROM saude_fichamedica WHERE id_fichamedica = :idFichaMedica");
        $stmt->bindParam(':idFichaMedica', $idFichaMedica, PDO::PARAM_INT);
        $stmt->execute();

        $idPessoa = $stmt->fetchColumn();
        return $idPessoa ? (int)$idPessoa : null;
    }

    public function obterDataNascimentoPorPessoaId(int $idPessoa): ?string
    {
        $pdo = Conexao::connect();
        $stmt = $pdo->prepare("SELECT p.data_nascimento FROM pessoa p JOIN atendido a ON p.id_pessoa = a.pessoa_id_pessoa WHERE a.pessoa_id_pessoa = :idPessoa");
        $stmt->bindParam(':idPessoa', $idPessoa, PDO::PARAM_INT);
        $stmt->execute();

        $dataNascimento = $stmt->fetchColumn();
        if ($dataNascimento === '0000-00-00') {
            return null;
        }
        return $dataNascimento ?: null;
    }

    public function obterDataNascimentoPorFichaMedica(int $idFichaMedica): ?string
    {
        $idPessoa = $this->obterPessoaIdPorFichaMedica($idFichaMedica);
        if (!$idPessoa) {
            return null;
        }

        return $this->obterDataNascimentoPorPessoaId($idPessoa);
    }

    public function formatoDataDMY($data)
    {
        $data_arr = explode("-", $data);

        $datad = $data_arr[2] . '/' . $data_arr[1] . '/' . $data_arr[0];

        return $datad;
    }

    public function selecionarCadastro($cpf)
    {
        $pdo = Conexao::connect();
        $valor = 0;
        $sqlConsultaFunc = "select pessoa_id_pessoa from atendido where pessoa_id_pessoa = (SELECT id_pessoa from pessoa where cpf = :cpf)";
        $stmtConsultaFunc = $pdo->prepare($sqlConsultaFunc);
        $stmtConsultaFunc->bindParam(':cpf', $cpf);
        $stmtConsultaFunc->execute();
        $consultaFunc = $stmtConsultaFunc->fetchAll(PDO::FETCH_ASSOC);
        if ($consultaFunc == null) {
            $consultaCPF = $pdo->query("select cpf,id_pessoa from pessoa;")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($consultaCPF as $key => $value) {
                if ($cpf == $value['cpf']) {
                    $valor++;
                }
            }
            if ($valor == 0) {
                header("Location: ../html/atendido/Cadastro_Atendido.php?cpf=$cpf");
                exit;
            } else {
                header("Location: ../html/atendido/cadastro_atendido_pessoa_existente.php?cpf=$cpf");
                exit;
            }
        } else {
            header("Location: ../html/atendido/pre_cadastro_atendido.php?msg_e=Erro, Atendido já cadastrado no sistema.");
            exit;
        }
    }

    public function incluir($atendido, $cpf)
    {
        $pdo = Conexao::connect();


        $pdo->beginTransaction();

        $sqlPessoa = "INSERT INTO pessoa (cpf, nome, sobrenome, sexo, email, telefone, data_nascimento, cns)
                  VALUES (:cpf, :nome, :sobrenome, :sexo, :email, :telefone, :dataNascimento, :cns)";
        $stmtPessoa = $pdo->prepare($sqlPessoa);

        $nome           = $atendido->getNome();
        $sobrenome      = $atendido->getSobrenome();
        $sexo           = $atendido->getSexo();
        $email          = $atendido->getEmail();
        $telefone       = $atendido->getTelefone();
        $dataNascimento = $atendido->getDataNascimento();
        $cns            = $atendido->getCns();
        if (empty($dataNascimento)) {
            $dataNascimento = null;
        }

        $stmtPessoa->bindParam(':cpf',            $cpf);
        $stmtPessoa->bindValue(':nome',           $nome);
        $stmtPessoa->bindValue(':sobrenome',      $sobrenome);
        $stmtPessoa->bindValue(':sexo',           $sexo);
        $stmtPessoa->bindValue(':email',          $email);
        $stmtPessoa->bindValue(':telefone',       $telefone);
        $stmtPessoa->bindValue(':dataNascimento', $dataNascimento);
        $stmtPessoa->bindValue(':cns',            $cns);
        $stmtPessoa->execute();

        $idPessoa = $pdo->lastInsertId();

        $sqlAtendido = "INSERT INTO atendido (pessoa_id_pessoa, atendido_tipo_idatendido_tipo, atendido_status_idatendido_status)
                    VALUES (:pessoaId, :tipo, :status)";
        $stmtAtendido = $pdo->prepare($sqlAtendido);

        $intTipo   = $atendido->getIntTipo();
        $intStatus = $atendido->getIntStatus();

        $stmtAtendido->bindValue(':pessoaId', $idPessoa, PDO::PARAM_INT);
        $stmtAtendido->bindValue(':tipo',     $intTipo, PDO::PARAM_INT);
        $stmtAtendido->bindValue(':status',   $intStatus, PDO::PARAM_INT);

        $stmtAtendido->execute();

        $idAtendido = $pdo->lastInsertId();

        $pdo->commit();

        return $idAtendido;
    }

    public function criarPorPessoa(int $idPessoa, int $tipo, int $status): int
    {
        $pdo = $this->pdo;

        $sql = "INSERT INTO atendido
              (pessoa_id_pessoa, atendido_tipo_idatendido_tipo, atendido_status_idatendido_status)
            VALUES
              (:idPessoa, :tipo, :status)";

        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':idPessoa', $idPessoa, PDO::PARAM_INT);
        $stmt->bindParam(':tipo', $tipo, PDO::PARAM_INT);
        $stmt->bindParam(':status', $status, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$pdo->lastInsertId();
    }


    // incluirExistente

    public function incluirExistente($atendido, int $idPessoa, string $sobrenome): int
    {
        $sql = "UPDATE pessoa
            SET sobrenome = :sobrenome, sexo = :sexo, cns = :cns
            WHERE id_pessoa = :id_pessoa;";

        $sql2 = "INSERT INTO atendido(pessoa_id_pessoa, atendido_tipo_idatendido_tipo, atendido_status_idatendido_status)
             VALUES(:id_pessoa, :intTipo, :intStatus)";

        $pdo = $this->pdo;

        $stmt  = $pdo->prepare($sql);
        $stmt2 = $pdo->prepare($sql2);

        $sobrenomeAtendido = $atendido->getSobrenome();
        $sexo      = $atendido->getSexo();
        $tipo      = $atendido->getIntTipo();
        $status    = $atendido->getIntStatus();
        $cns       = $atendido->getCns();

        $stmt->bindParam(':id_pessoa', $idPessoa, PDO::PARAM_INT);
        $stmt->bindValue(':sobrenome', $sobrenomeAtendido);
        $stmt->bindValue(':sexo', $sexo);
        $stmt->bindValue(':cns', $cns);

        $stmt2->bindParam(':id_pessoa', $idPessoa, PDO::PARAM_INT);
        $stmt2->bindValue(':intTipo', $tipo, PDO::PARAM_INT);
        $stmt2->bindValue(':intStatus', $status, PDO::PARAM_INT);

        try {
            $pdo->beginTransaction();

            $stmt->execute();

            try {
                $stmt2->execute();
            } catch (PDOException $e) {
                $sqlState   = $e->getCode();
                $driverCode = $e->errorInfo[1] ?? null;

                if ($sqlState === '23000' && (int)$driverCode === 1062) {
                    $pdo->rollBack();
                    throw new RuntimeException('Já existe atendido cadastrado para esta pessoa.');
                }

                throw $e;
            }

            $idAtendido = (int)$pdo->lastInsertId();

            //verificar se a pessoa possui processo de aceitação concluído
            $processoConcluidoSql = "SELECT id, id_status FROM processo_aceitacao WHERE id_pessoa=:idPessoa AND id_status=2";

            $stmtProcesso = $pdo->prepare($processoConcluidoSql);
            $stmtProcesso->bindParam(':idPessoa', $idPessoa, PDO::PARAM_INT);
            $stmtProcesso->execute();

            if ($stmtProcesso->rowCount() > 0) {
                //Inserir documentações
                $idProcesso = $stmtProcesso->fetch(PDO::FETCH_ASSOC)['id'];

                $paDao = new PaArquivoDAO($pdo);

                $arquivosProcesso = $paDao->listarComTipoPorProcesso($idProcesso);

                $atDocDao = new AtendidoDocumentacaoMySql($pdo);

                foreach ($arquivosProcesso as $arquivo) {
                    $idPessoaArquivo = (int)$arquivo['id_pessoa_arquivo'];
                    $idTipoDoc = (int)($arquivo['id_tipo_documentacao'] ?? null);

                    if ($idTipoDoc <= 0) {
                        $idTipoDoc = 1;
                    }

                    $dto = new AtendidoDocumentacaoDTO([
                        'id_atendido' => $idAtendido,
                        'id_tipo_documentacao' => $idTipoDoc,
                        'id_pessoa_arquivo' => $idPessoaArquivo
                    ]);

                    $obj = new AtendidoDocumentacao($dto, $atDocDao);
                    if ($obj->create() === false) {
                        throw new RuntimeException('Falha ao vincular documentação ao atendido.');
                    }
                }
            }

            $pdo->commit();

            return $idAtendido;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function existeAtendido(int $id): bool
    {
        $pdo = Conexao::connect();
        $stmt = $pdo->prepare("SELECT idatendido FROM atendido WHERE idatendido = :id");
        $stmt->execute([':id' => $id]);
        return (bool) $stmt->fetch();
    }

    public function obterIdFichaMedicaPorAtendido(int $id) : ?int 
    {
        $sql = "SELECT sf.id_fichamedica FROM saude_fichamedica sf JOIN atendido a ON (a.pessoa_id_pessoa = sf.id_pessoa) WHERE a.idatendido = :id LIMIT 1";

        $stmtIdFicha = $this->pdo->prepare($sql);
        $stmtIdFicha->bindValue(':id', $id, PDO::PARAM_INT);
        $stmtIdFicha->execute();

        $idFichaMedica = $stmtIdFicha->fetchColumn(); 
        return $idFichaMedica ? (int)$idFichaMedica : null;
    }

    public function listarDocumentacaoFuncional(int $idAtendido): array
    {
        $pdo = Conexao::connect();
        $stmt = $pdo->prepare(
            "SELECT * FROM atendido_documentacao a 
            JOIN atendido_docs_atendidos doca ON a.atendido_docs_atendidos_idatendido_docs_atendidos = doca.idatendido_docs_atendidos 
            JOIN pessoa_arquivo pa ON a.id_pessoa_arquivo = pa.id 
            WHERE atendido_idatendido = :idAtendido"
        );
        $stmt->bindParam(':idAtendido', $idAtendido, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //reformular o método, não deve ser possível deletar um atendido da base de dados.
    public function excluir($id)
    {
        /*
            $sql1 = "DELETE FROM atendido WHERE idatendido=$id";
            $sql2 = "DELETE FROM atendido_ocorrencia WHERE atendido_idatendido=$id";
            $sqlAux1 = "SELECT pessoa_id_pessoa FROM atendido WHERE idatendido=$id";
            $sql3 = "DELETE FROM pessoa WHERE id_pessoa=:idPessoa";
            $sql4 = "DELETE * FROM atendido_documentacao WHERE atendido_idatendido=$id";

            $pdo = Conexao::connect();

            $pdo->beginTransaction();

            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmtAux1 = $pdo->prepare($sqlAux1);
            $stmtAux1->execute();
            $pessoaID = $stmtAux1->fetch(PDO::FETCH_ASSOC);
            $pessoaID = $pessoaID['pessoa_id_pessoa'];

            $stmt3 = $pdo->prepare($sql3);
            $stmt3->bindParam(':idPessoa', $pessoaID);

            $stmt2 = $pdo->prepare($sql2);
            $stmt2->execute();
            
            $stmt = $pdo->prepare($sql1);
            
            if($stmt->execute()){
                $stmt3->execute();
                $pdo->commit();
            }else{
                $pdo->rollBack();
            }

            $pdo = null;
        */
    }

    public function alterarImagem($idatendido, $imagem)
    {
        $imagem = base64_encode($imagem);
        try {
            $pdo = Conexao::connect();

            $sqlPessoa = "SELECT pessoa_id_pessoa FROM atendido WHERE idatendido = :idatendido";
            $stmtPessoa = $pdo->prepare($sqlPessoa);
            $stmtPessoa->bindParam(':idatendido', $idatendido, PDO::PARAM_INT);
            $stmtPessoa->execute();
            $id_pessoa = $stmtPessoa->fetch(PDO::FETCH_ASSOC)["pessoa_id_pessoa"] ?? null;

            $sql = "UPDATE pessoa SET imagem = :imagem WHERE id_pessoa = :pessoa_id_pessoa;";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':pessoa_id_pessoa', $id_pessoa, PDO::PARAM_INT);
            $stmt->bindParam(':imagem', $imagem);
            $stmt->execute();
        } catch (PDOException $e) {
            Util::tratarException($e);
        }
    }

    // Editar
    public function alterar($atendido)
    {
        $sql = 'update pessoa as p inner join atendido as a on p.id_pessoa=a.pessoa_id_pessoa set p.senha=:senha,p.nome=:nome, p.sobrenome=:sobrenome,p.cpf=:cpf,p.sexo=:sexo,p.email=:email,p.telefone=:telefone,data_nascimento=:data_nascimento,p.imagem=:imagem,p.cep=:cep,p.estado=:estado,p.cidade=:cidade,p.bairro=:bairro,p.logradouro=:logradouro,p.numero_endereco=:numero_endereco,p.complemento=:complemento,p.ibge=:ibge,p.registro_geral=:registro_geral,p.orgao_emissor=:orgao_emissor,p.data_expedicao=:data_expedicao,p.nome_pai=:nome_pai,p.nome_mae=:nome_mae,p.intTipo_sanguineo=:intTipo_sanguineo,i.nome_contato_urgente=:nome_contato_urgente,i.strTelefone_contato_urgente_1=:strTelefone_contato_urgente_1,i.strTelefone_contato_urgente_2=:strTelefone_contato_urgente_2,i.strTelefone_contato_urgente_3=:strTelefone_contato_urgente_3,i.observacao=:observacao,i.certidao_nascimento=:certidao,i.curatela=:curatela,i.inss=:inss,i.loas=:loas,i.bpc=:bpc,i.funrural=:funrural,i.saf=:saf,i.sus=:sus,i.certidao_casamento=:certidao_casamento,i.ctps=:ctps,i.titulo=:titulo where a.pessoa_id_pessoa=:id_pessoa';

        $sql = str_replace("'", "\'", $sql);
        $pdo = Conexao::connect();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $nome = $atendido->getNome();
        $sobrenome = $atendido->getSobrenome();
        $cpf = $atendido->getCpf();
        $sexo = $atendido->getSexo();
        $email = $atendido->getEmail();
        $telefone = $atendido->getTelefone();
        $nascimento = $atendido->getDataNascimento();

        $stmt = $pdo->prepare($sql);

        $stmt->bindValue(':nome', $nome);
        $stmt->bindValue(':sobrenome', $sobrenome);
        $stmt->bindValue(':cpf', $cpf);
        $stmt->bindValue(':sexo', $sexo);
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':telefone', $telefone);
        $stmt->bindValue(':data_nascimento', $nascimento);
        $stmt->execute();
    }
    public function listarTodos($status)
    {
        if (!isset($status)) {
            $status = 1;
        }

        $atendidos = array();
        $pdo = Conexao::connect();

        $consulta = $pdo->prepare("SELECT p.nome,p.sobrenome,p.cpf,p.telefone,a.idatendido FROM pessoa p INNER JOIN atendido a 
            ON p.id_pessoa = a.pessoa_id_pessoa WHERE a.atendido_status_idatendido_status = ?");

        $consulta->bindParam(1, $status, PDO::PARAM_INT);
        $consulta->execute();

        $x = 0;
        while ($linha = $consulta->fetch(PDO::FETCH_ASSOC)) {
            $telefone = (!empty($linha['telefone']) && $linha['telefone'] !== 'null') ? $linha['telefone'] : 'Não informado';

            if ($linha['cpf'] === "Não informado" || $linha['cpf'] === null) {
                $atendidos[$x] = array('cpf' => 'Não informado', 'nome' => $linha['nome'], 'sobrenome' => $linha['sobrenome'], 'telefone' => $telefone, 'id' => $linha['idatendido']);
            } else {
                $atendidos[$x] = array('cpf' => $linha['cpf'], 'nome' => $linha['nome'], 'sobrenome' => $linha['sobrenome'], 'telefone' => $telefone, 'id' => $linha['idatendido']);
            }
            $x++;
        }

        return json_encode($atendidos);
    }


    public function listarTodos2()
    {
        $pessoas = array();
        $pdo = Conexao::connect();
        $consulta = $pdo->query("SELECT p.nome,p.sobrenome,p.cpf,i.id_pessoa FROM pessoa p INNER JOIN pessoa i ON p.id_pessoa = i.id_pessoa");

        $x = 0;
        while ($linha = $consulta->fetch(PDO::FETCH_ASSOC)) {
            if ($linha['cpf'] === "Não informado" || $linha['cpf'] === null) {
                $pessoas[$x] = array('cpf' => 'Não informado', 'nome' => $linha['nome'], 'sobrenome' => $linha['sobrenome'], 'id' => $linha['id_pessoa']);
            } else {
                $pessoas[$x] = array('cpf' => $linha['cpf'], 'nome' => $linha['nome'], 'sobrenome' => $linha['sobrenome'], 'id' => $linha['id_pessoa']);
            }
            $x++;
        }

        return $pessoas;
    }

    public function getIdPessoaByIdAtendido(int $idAtendido): int
    {
        $query = 'SELECT pessoa_id_pessoa FROM atendido WHERE idatendido=:idAtendido';

        $stmt = $this->pdo->prepare($query);
        $stmt->bindParam(':idAtendido', $idAtendido, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC)['pessoa_id_pessoa'];
    }

    public function listar($id)
    {
        $pdo = Conexao::connect();

        $sql = "SELECT a.idatendido AS id, a.idatendido, a.pessoa_id_pessoa, p.imagem,p.nome,p.sobrenome,p.cpf, p.sexo, p.email, p.telefone,p.data_nascimento, p.cep,p.estado,p.cidade,p.bairro,p.logradouro,p.numero_endereco,p.complemento,p.ibge,p.registro_geral,p.orgao_emissor,p.data_expedicao,p.nome_pai,p.nome_mae,p.tipo_sanguineo,p.cns, a.atendido_status_idatendido_status FROM pessoa p LEFT JOIN atendido a ON p.id_pessoa = a.pessoa_id_pessoa WHERE a.idatendido=:id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $id);

        $stmt->execute();
        $pessoa = array();
        while ($linha = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($linha['cpf'] === "Não informado") {
                $pessoa[] = array('id' => $linha['id'], 'idatendido' => $linha['idatendido'], 'id_pessoa' => $linha['pessoa_id_pessoa'], 'imagem' => $linha['imagem'], 'nome' => $linha['nome'], 'sobrenome' => $linha['sobrenome'], 'cpf' => $linha['cpf'], 'sexo' => $linha['sexo'], 'email' => $linha['email'], 'telefone' => $linha['telefone'], 'data_nascimento' => $linha['data_nascimento'], 'cep' => $linha['cep'], 'estado' => $linha['estado'], 'cidade' => $linha['cidade'], 'bairro' => $linha['bairro'], 'logradouro' => $linha['logradouro'], 'numero_endereco' => $linha['numero_endereco'], 'complemento' => $linha['complemento'], 'ibge' => $linha['ibge'], 'registro_geral' => $linha['registro_geral'], 'orgao_emissor' => $linha['orgao_emissor'], 'data_expedicao' => $linha['data_expedicao'], 'nome_pai' => $linha['nome_pai'], 'nome_mae' => $linha['nome_mae'], 'tipo_sanguineo' => $linha['tipo_sanguineo'], 'cns' => $linha['cns'], 'imgdoc' => $linha['imgdoc'] ?? null, 'descricao' => $linha['descricao'] ?? null, 'id_documento' => $linha['id_documento'] ?? null, 'status' => $linha['atendido_status_idatendido_status']);
            } else {
                $pessoa[] = array('id' => $linha['id'], 'idatendido' => $linha['idatendido'], 'id_pessoa' => $linha['pessoa_id_pessoa'], 'imagem' => $linha['imagem'], 'nome' => $linha['nome'], 'sobrenome' => $linha['sobrenome'], 'cpf' => $linha['cpf'],'sexo' => $linha['sexo'], 'email' => $linha['email'], 'telefone' => $linha['telefone'], 'data_nascimento' => $linha['data_nascimento'], 'cep' => $linha['cep'], 'estado' => $linha['estado'], 'cidade' => $linha['cidade'], 'bairro' => $linha['bairro'], 'logradouro' => $linha['logradouro'], 'numero_endereco' => $linha['numero_endereco'], 'complemento' => $linha['complemento'], 'ibge' => $linha['ibge'], 'registro_geral' => $linha['registro_geral'], 'orgao_emissor' => $linha['orgao_emissor'], 'data_expedicao' => $linha['data_expedicao'], 'nome_pai' => $linha['nome_pai'], 'nome_mae' => $linha['nome_mae'], 'tipo_sanguineo' => $linha['tipo_sanguineo'], 'cns' => $linha['cns'], 'imgdoc' => $linha['imgdoc'] ?? null, 'descricao' => $linha['descricao'] ?? null, 'id_documento' => $linha['id_documento'] ?? null, 'status' => $linha['atendido_status_idatendido_status']);
            }
        }

        return json_encode($pessoa);
    }

    public function listarcpf()
    {
        $cpfs = array();
        $pdo = Conexao::connect();
        $consulta = $pdo->query("SELECT cpf from pessoa p INNER JOIN atendido a ON(p.id_pessoa=a.pessoa_id_pessoa)");
        $x = 0;
        while ($linha = $consulta->fetch(PDO::FETCH_ASSOC)) {
            $cpfs[$x] = array('cpf' => $linha['cpf']);
            $x++;
        }

        return json_encode($cpfs);
    }

    public function buscarCpfPorId(int $idAtendido)
    {
        $pdo = Conexao::connect();

        $sql = "SELECT p.cpf FROM atendido a
                JOIN pessoa p ON a.pessoa_id_pessoa = p.id_pessoa
                WHERE a.idatendido = :idatendido";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':idatendido', $idAtendido, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchColumn();
    }

    public function cpfJaCadastrado(string $cpf, int $idAtendido): bool
    {
        $pdo = Conexao::connect();

        $sql = "SELECT COUNT(*) FROM pessoa
                WHERE cpf = :cpf
                AND id_pessoa != (
                    SELECT pessoa_id_pessoa FROM atendido
                    WHERE idatendido = :idatendido
                )";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':cpf', $cpf);
        $stmt->bindValue(':idatendido', $idAtendido, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchColumn() > 0;
    }

    public function buscarDataExpedicaoPorId(int $idAtendido)
    {
        $pdo = Conexao::connect();

        $sql = "SELECT p.data_expedicao FROM atendido a
                JOIN pessoa p ON a.pessoa_id_pessoa = p.id_pessoa
                WHERE a.idatendido = :idatendido";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':idatendido', $idAtendido, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    public function alterarInfPessoal($atendido)
    {
        $pdo = Conexao::connect();

        $sql_id_pessoa = "SELECT pessoa_id_pessoa FROM atendido WHERE idatendido = :idatendido";
        $stmt_id = $pdo->prepare($sql_id_pessoa);
        $idAtendido = $atendido->getIdatendido();
        $stmt_id->bindValue(':idatendido', $idAtendido, PDO::PARAM_INT);
        $stmt_id->execute();
        $id_pessoa = $stmt_id->fetchColumn();

        if (!$id_pessoa) {
            throw new Exception("Atendido não encontrado");
        }

        $sql_cpf_atual = "SELECT cpf FROM pessoa WHERE id_pessoa = :id_pessoa";
        $stmt_cpf = $pdo->prepare($sql_cpf_atual);
        $stmt_cpf->bindValue(':id_pessoa', $id_pessoa, PDO::PARAM_INT);
        $stmt_cpf->execute();
        $cpfAtual = $stmt_cpf->fetchColumn();

        $cns = $atendido->getCns();

        $sql = "UPDATE pessoa SET
            nome = :nome,
            sobrenome = :sobrenome,
            sexo = :sexo,
            email = :email,
            telefone = :telefone,
            data_nascimento = :data_nascimento,
            tipo_sanguineo = :tipo_sanguineo,
            cns = :cns";

        $params = [
            ':nome' => $atendido->getNome(),
            ':sobrenome' => $atendido->getSobrenome(),
            ':sexo' => $atendido->getSexo(),
            ':email' => $atendido->getEmail(),
            ':telefone' => $atendido->getTelefone(),
            ':data_nascimento' => $atendido->getDataNascimento(),
            ':tipo_sanguineo' => $atendido->getTipoSanguineo(),
            ':cns' => ($cns !== '' ? $cns : null)
        ];

        if ($cpfAtual === null || $cpfAtual === '' || $cpfAtual === 'Não informado') {
            $sql .= ", cpf = :cpf";
            $params[':cpf'] = $atendido->getCpf();
        }

        $sql .= " WHERE id_pessoa = :id_pessoa";
        $params[':id_pessoa'] = $id_pessoa;

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, $value === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        }

        $stmt->execute();
    }


    public function alterarDocumentacao($atendido)
    {
        try {

            $sql = 'update pessoa as p inner join atendido as a on p.id_pessoa=a.pessoa_id_pessoa set registro_geral=:registro_geral,orgao_emissor=:orgao_emissor,data_expedicao=:data_expedicao,cpf=:cpf where idatendido=:idatendido';

            $sql = str_replace("'", "\'", $sql);

            $pdo = Conexao::connect();
            $stmt = $pdo->prepare($sql);

            $cpf = $atendido->getCpf();
            $idatendido = $atendido->getIdatendido();
            $registro_geral = $atendido->getRegistroGeral();
            $orgao_emissor = $atendido->getOrgaoEmissor();
            $data_expedicao = $atendido->getDataExpedicao();

            /*if(count($data_expedicao) <10){
                $data_expedicao= null;
            }*/

            /* $cpf='065.123.587-16';
            $idatendido=1;
            $registro_geral='22.555.555-7';
            $orgao_emissor='detram';
            $data_expedicao='2003-11-28';*/

            $stmt->bindValue(':cpf', $cpf);
            $stmt->bindValue(':idatendido', $idatendido, PDO::PARAM_INT);
            $stmt->bindValue(':registro_geral', $registro_geral);
            $stmt->bindValue(':orgao_emissor', $orgao_emissor);
            $stmt->bindValue(':data_expedicao', $data_expedicao);
            $stmt->execute();
        } catch (PDOException $e) {
            Util::tratarException($e);
        }
    }
    public function alterarEndereco($atendido)
    {
        try {
            $sql = 'update pessoa as p inner join atendido as a on p.id_pessoa=a.pessoa_id_pessoa set cep=:cep,estado=:estado,cidade=:cidade,bairro=:bairro,logradouro=:logradouro,numero_endereco=:numero_endereco,complemento=:complemento,ibge=:ibge where idatendido=:idatendido';

            $sql = str_replace("'", "\'", $sql);

            $pdo = Conexao::connect();
            $stmt = $pdo->prepare($sql);

            $idatendido = $atendido->getIdatendido();
            $cep = $atendido->getCep();
            $estado = $atendido->getEstado();
            $cidade = $atendido->getCidade();
            $bairro = $atendido->getBairro();
            $logradouro = $atendido->getLogradouro();
            $numero_endereco = $atendido->getNumeroEndereco();
            $complemento = $atendido->getComplemento();
            $ibge = $atendido->getIbge();

            $stmt->bindValue(':idatendido', $idatendido, PDO::PARAM_INT);
            $stmt->bindValue(':cep', $cep);
            $stmt->bindValue(':estado', $estado);
            $stmt->bindValue(':cidade', $cidade);
            $stmt->bindValue(':bairro', $bairro);
            $stmt->bindValue(':logradouro', $logradouro);
            $stmt->bindValue(':numero_endereco', $numero_endereco);
            $stmt->bindValue(':complemento', $complemento);
            $stmt->bindValue(':ibge', $ibge);
            $stmt->execute();
        } catch (PDOException $e) {
            Util::tratarException($e);
        }
    }

    public function listarSobrenome($cpf)
    {
        try {
            $pessoa = array();
            $pdo = Conexao::connect();
            $sql = "SELECT sobrenome from pessoa WHERE cpf = :cpf";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':cpf', $cpf);
            $stmt->execute();
            $linha = $stmt->fetch(PDO::FETCH_ASSOC);
            // $x=0;
            // while($linha = $consulta->fetch(PDO::FETCH_ASSOC)){
            //     $pessoa[$x]=$linha['id_pessoa'];
            //     $x++;
            // }
        } catch (PDOException $e) {
            Util::tratarException($e);
        }
        // return $pessoa;
        return $linha['sobrenome'];
    }


    public function listarIdPessoa($cpf)
    {
        try {
            $pessoa = array();
            $pdo = Conexao::connect();
            $sql = "SELECT id_pessoa from pessoa WHERE cpf = :cpf";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':cpf', $cpf);
            $stmt->execute();
            $linha = $stmt->fetch(PDO::FETCH_ASSOC);
            // $x=0;
            // while($linha = $consulta->fetch(PDO::FETCH_ASSOC)){
            //     $pessoa[$x]=$linha['id_pessoa'];
            //     $x++;
            // }
        } catch (PDOException $e) {
            Util::tratarException($e);
        }
        // return $pessoa;
        return $linha['id_pessoa'];
    }

    public function listarPessoaExistente($cpf)
    {
        try {

            $pdo = Conexao::connect();
            $sql = "SELECT id_pessoa,nome,sobrenome,sexo,email,telefone,data_nascimento,cpf FROM `pessoa` WHERE cpf = :cpf";
            // $cpf = '577.153.780-20';
            // echo file_put_contents('ar.txt', $cpf);
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':cpf', $cpf);
            // echo file_put_contents('ar.txt', $sql);

            $stmt->execute();
            $funcionario = array();

            while ($linha = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $funcionario[] = array('id_pessoa' => $linha['id_pessoa'], 'cpf' => $linha['cpf'], 'nome' => $linha['nome'], 'sobrenome' => $linha['sobrenome'], 'sexo' => $linha['sexo'], 'data_nascimento' => $this->formatoDataDMY($linha['data_nascimento']), 'email' => $linha['email'],'telefone' => $linha['telefone']);
            }
        } catch (PDOException $e) {
            Util::tratarException($e);
        }
        return json_encode($funcionario);
    }

    public function alterarStatus($idAtendido, $idStatus)
    {
        $sql = 'UPDATE atendido SET atendido_status_idatendido_status=:idStatus WHERE idatendido=:idAtendido';

        $pdo = Conexao::connect();

        $stmt = $pdo->prepare($sql);

        $stmt->bindParam(':idStatus', $idStatus);
        $stmt->bindParam(':idAtendido', $idAtendido);

        $stmt->execute();
    }
}