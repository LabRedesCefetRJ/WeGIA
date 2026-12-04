<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'config.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
require_once ROOT . "/dao/Conexao.php";
require_once ROOT . "/classes/Funcionario.php";
require_once ROOT . "/Functions/funcoes.php";

class FuncionarioDAO
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        is_null($pdo) ? $this->pdo = Conexao::connect() : $this->pdo = $pdo;
    }

    public function verificaAdm($id)
    {
        $buscaAdm = 'SELECT * FROM pessoa WHERE id_pessoa=:id AND adm_configurado=1';

        $stmt = $this->pdo->prepare($buscaAdm);
        $stmt->bindParam(':id', $id);

        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            return true;
        }

        return false;
    }

    public function getIdFuncionarioComIdPessoa($idPessoa)
    {
        $stmt = $this->pdo->prepare("
                SELECT id_funcionario 
                FROM pessoa p 
                JOIN funcionario f ON (p.id_pessoa = f.id_pessoa) 
                WHERE f.id_pessoa = :id_pessoa
            ");
        $stmt->bindParam(":id_pessoa", $idPessoa);
        $stmt->execute();
        $func = $stmt->fetch(PDO::FETCH_ASSOC);

        return $func["id_funcionario"];
    }

    public function listarIdPessoa($cpf)
    {
        try {
            $stmtConsulta = $this->pdo->prepare("SELECT id_pessoa from pessoa WHERE cpf=:cpf");
            $stmtConsulta->bindParam(':cpf', $cpf);
            $stmtConsulta->execute();
            $linha = $stmtConsulta->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            Util::tratarException($e);
        }

        return $linha['id_pessoa'];
    }

    public function listarSobrenome($cpf)
    {
        try {
            $stmtConsulta = $this->pdo->prepare("SELECT sobrenome from pessoa WHERE cpf=:cpf");
            $stmtConsulta->bindParam(':cpf', $cpf);
            $stmtConsulta->execute();
            $linha = $stmtConsulta->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            Util::tratarException($e);
        }

        return $linha['sobrenome'];
    }

    public function listarSituacao($cpf)
    {
        try {
            $stmtConsulta = $this->pdo->prepare("SELECT situacao from pessoa WHERE cpf=:cpf");
            $stmtConsulta->bindParam(':cpf', $cpf);
            $stmtConsulta->execute();
            $linha = $stmtConsulta->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            Util::tratarException($e);
        }

        return $linha['situacao'];
    }

    public function formatoDataDMY($data)
    {
        if ($data) {
            $data_arr = explode("-", $data);

            $datad = $data_arr[2] . '/' . $data_arr[1] . '/' . $data_arr[0];

            return $datad;
        }
        return "Sem informação";
    }

    //refatorar, muitas responsabilidades em um mesmo método.
    public function selecionarCadastro(string $cpf)
    {
        $cpf = trim($cpf);

        $stmt = $this->pdo->prepare("SELECT f.id_pessoa FROM funcionario f JOIN pessoa p ON(p.id_pessoa=f.id_pessoa) WHERE p.cpf =:cpf"); //<-- dados estão sendo puxados da tabela errada, puxar da tabela pessoa 
        $stmt->bindValue(':cpf', $cpf, PDO::PARAM_STR);
        $stmt->execute();

        $consultaFuncionario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$consultaFuncionario) {
            $stmtConsultaCPF = $this->pdo->prepare("SELECT cpf,id_pessoa FROM pessoa WHERE cpf =:cpf");
            $stmtConsultaCPF->bindValue(':cpf', $cpf, PDO::PARAM_STR);
            $stmtConsultaCPF->execute();

            $consultaCPF = $stmtConsultaCPF->fetch(PDO::FETCH_ASSOC);

            if (!$consultaCPF) {
                header('Location: ../html/funcionario/cadastro_funcionario.php?cpf=' . htmlspecialchars($cpf));
                exit();
            } else {
                header('Location: ../html/funcionario/cadastro_funcionario_pessoa_existente.php?cpf=' . htmlspecialchars($cpf));
                exit();
            }
        } else {
            header("Location: ../html/funcionario/pre_cadastro_funcionario.php?msg_e=Erro, Funcionário já cadastrado no sistema.");
            exit();
        }
    }

    public function incluir($funcionario, $cpf)
    {
        $sql = 'call cadfuncionario(:nome,:sobrenome,:cpf,:senha,:sexo,:email,:telefone,:data_nascimento,:imagem,:cep,:estado,:cidade,:bairro,:logradouro,:numero_endereco,:complemento,:ibge,:registro_geral,:orgao_emissor,:data_expedicao,:tipo_sangue,:data_admissao,:pis,:ctps,:uf_ctps,:numero_titulo,:zona,:secao,:certificado_reservista_numero,:certificado_reservista_serie,:id_situacao,:id_cargo)';

        $sql = str_replace("'", "\'", $sql);

        $stmt = $this->pdo->prepare($sql);
        $nome = $funcionario->getNome();
        $sobrenome = $funcionario->getSobrenome();
        $senha = $funcionario->getSenha();
        $sexo = $funcionario->getSexo();
        $email = $funcionario->getEmail();
        $telefone = $funcionario->getTelefone();
        $nascimento = $funcionario->getDataNascimento();
        $imagem = $funcionario->getImagem();
        $cep = $funcionario->getCep();
        $estado = $funcionario->getEstado();
        $cidade = $funcionario->getCidade();
        $bairro = $funcionario->getBairro();
        $logradouro = $funcionario->getLogradouro();
        $numeroEndereco = $funcionario->getNumeroEndereco();
        $complemento = $funcionario->getComplemento();
        $ibge = $funcionario->getIbge();
        $rg = $funcionario->getRegistroGeral();
        $orgaoEmissor = $funcionario->getOrgaoEmissor();
        $dataExpedicao = $funcionario->getDataExpedicao();

        // Converte vazio para NULL
        $rg = empty($rg) ? null : $rg;
        $orgaoEmissor = empty($orgaoEmissor) ? null : $orgaoEmissor;
        $dataExpedicao = empty($dataExpedicao) ? null : $dataExpedicao;

        $sangue = $funcionario->getTipoSanguineo();
        $dataAdmissao = $funcionario->getData_admissao();
        $pis = $funcionario->getPis();
        $ctps = $funcionario->getCtps();
        $ufCtps = $funcionario->getUf_ctps();
        $numeroTitulo = $funcionario->getNumero_titulo();
        $zona = $funcionario->getZona();
        $secao = $funcionario->getSecao();
        $certificadoReservistaNumero = $funcionario->getCertificado_reservista_numero();
        $certificadoReservistaSerie = $funcionario->getCertificado_reservista_serie();
        $situacao = $funcionario->getId_situacao();
        $cargo = $funcionario->getId_cargo();

        $stmt->bindParam(':nome', $nome);
        $stmt->bindParam(':sobrenome', $sobrenome);
        $stmt->bindParam(':id_cargo', $cargo);
        $stmt->bindParam(':cpf', $cpf);
        $stmt->bindParam(':senha', $senha);
        $stmt->bindParam(':sexo', $sexo);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':telefone', $telefone);
        $stmt->bindParam(':data_nascimento', $nascimento);
        $stmt->bindParam(':imagem', $imagem);
        $stmt->bindParam(':cep', $cep);
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':cidade', $cidade);
        $stmt->bindParam(':bairro', $bairro);
        $stmt->bindParam(':logradouro', $logradouro);
        $stmt->bindParam(':numero_endereco', $numeroEndereco);
        $stmt->bindParam(':complemento', $complemento);
        $stmt->bindParam(':ibge', $ibge);
        $stmt->bindParam(':registro_geral', $rg);
        $stmt->bindParam(':orgao_emissor', $orgaoEmissor);
        $stmt->bindParam(':tipo_sangue', $sangue);
        $stmt->bindParam(':data_admissao', $dataAdmissao);
        $stmt->bindParam(':pis', $pis);
        $stmt->bindParam(':ctps', $ctps);
        $stmt->bindParam(':uf_ctps', $ufCtps);
        $stmt->bindParam(':numero_titulo', $numeroTitulo);
        $stmt->bindParam(':zona', $zona);
        $stmt->bindParam(':secao', $secao);
        $stmt->bindParam(':certificado_reservista_numero', $certificadoReservistaNumero);
        $stmt->bindParam(':certificado_reservista_serie', $certificadoReservistaSerie);
        $stmt->bindParam(':id_situacao', $situacao);
        $stmt->bindParam(':data_expedicao', $dataExpedicao);

        if ($stmt->execute()) {
            $busca = $this->pdo->prepare("SELECT f.id_funcionario FROM funcionario f JOIN pessoa p ON p.id_pessoa = f.id_pessoa WHERE p.cpf = :cpf ORDER BY f.id_funcionario DESC LIMIT 1");

            $busca->bindParam(':cpf', $cpf);
            $busca->execute();

            $idFuncionario = (int) $busca->fetchColumn();

            $cns = $funcionario->getCns();
            if ($idFuncionario && $cns !== null) {
                $stmtCns = $this->pdo->prepare("UPDATE pessoa p JOIN funcionario f ON f.id_pessoa = p.id_pessoa SET p.cns = :cns WHERE f.id_funcionario = :id_funcionario");
                $stmtCns->bindValue(':cns', $cns);
                $stmtCns->bindValue(':id_funcionario', $idFuncionario, PDO::PARAM_INT);
                $stmtCns->execute();
            }

            return $idFuncionario;
        }

        return null;
    }


    // incluirExistente
    public function incluirExistente($funcionario, $idPessoa, $sobrenome)
    {
        $sql = "UPDATE pessoa set sobrenome=:sobrenome, sexo=:sexo,orgao_emissor=:orgao_emissor,registro_geral=:registro_geral,data_expedicao=:data_expedicao WHERE id_pessoa=:id_pessoa;";

        $sql2 = "INSERT INTO funcionario(id_pessoa,id_cargo,id_situacao,data_admissao,certificado_reservista_numero,certificado_reservista_serie, ctps)
            values(:id_pessoa,:id_cargo,:id_situacao,:data_admissao,:certificado_reservista_numero,:certificado_reservista_serie, 'NULL')";

        $stmt = $this->pdo->prepare($sql);
        $stmt2 = $this->pdo->prepare($sql2);

        $nome = $funcionario->getNome();
        $sobrenome = $funcionario->getSobrenome();
        $cpf = $funcionario->getCpf();
        $sexo = $funcionario->getSexo();
        $email = $funcionario->getEmail();
        $telefone = $funcionario->getTelefone();
        $nascimento = $funcionario->getDataNascimento();
        $imagem = $funcionario->getImagem();

        $rg = $funcionario->getRegistroGeral();
        $orgaoEmissor = $funcionario->getOrgaoEmissor();
        $dataExpedicao = $funcionario->getDataExpedicao();
        // Converte vazio para NULL
        $rg = empty($rg) ? null : $rg;
        $orgaoEmissor = empty($orgaoEmissor) ? null : $orgaoEmissor;
        $dataExpedicao = empty($dataExpedicao) ? null : $dataExpedicao;

        $dataAdmissao = $funcionario->getData_admissao();
        $certificadoReservistaNumero = $funcionario->getCertificado_reservista_numero();
        $certificadoReservistaSerie = $funcionario->getCertificado_reservista_serie();
        $situacao = $funcionario->getId_situacao();
        $cargo = $funcionario->getId_cargo();

        $stmt->bindParam(':id_pessoa', $idPessoa);
        $stmt->bindParam(':registro_geral', $rg);
        $stmt->bindParam(':orgao_emissor', $orgaoEmissor);
        $stmt->bindParam(':data_expedicao', $dataExpedicao);
        $stmt->bindParam(':sobrenome', $sobrenome);
        $stmt->bindParam(':sexo', $sexo);

        $stmt2->bindParam(':id_pessoa', $idPessoa);
        $stmt2->bindParam(':id_cargo', $cargo);
        $stmt2->bindParam(':id_situacao', $situacao);
        $stmt2->bindParam(':data_admissao', $dataAdmissao);
        $stmt2->bindParam(':certificado_reservista_numero', $certificadoReservistaNumero);
        $stmt2->bindParam(':certificado_reservista_serie', $certificadoReservistaSerie);

        $stmt->execute();
        if ($stmt2->execute()) {
            return $this->pdo->lastInsertId();
        } else {
            throw new LogicException('Erro, não foi possível concluir a operação de cadastro.', 500);
        } 
    }

    // excluir
    public function excluir($id_funcionario)
    {
        $sql = 'UPDATE funcionario set id_situacao = 2 where id_funcionario = :id_funcionario';
        $sql = str_replace("'", "\'", $sql);

        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $this->pdo->prepare($sql);

        $stmt->bindParam(':id_funcionario', $id_funcionario, PDO::PARAM_INT);

        $stmt->execute();
    }

    // reativar
    public function reativar($id_funcionario)
    {
        $sql = 'UPDATE funcionario SET id_situacao = 1 WHERE id_funcionario = :id_funcionario';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id_funcionario', $id_funcionario, PDO::PARAM_INT);
        $stmt->execute();
    }

    // Editar
    public function alterarInfPessoal($funcionario)
    {
        $sql = 'update pessoa as p inner join funcionario as f on p.id_pessoa=f.id_pessoa set nome=:nome,sobrenome=:sobrenome,sexo=:sexo,email=:email,telefone=:telefone,data_nascimento=:data_nascimento,tipo_sanguineo=:tipo_sanguineo,cns=:cns where id_funcionario=:id_funcionario';

        $stmt = $this->pdo->prepare($sql);
        $nome = $funcionario->getNome();
        $sobrenome = $funcionario->getSobrenome();
        $id_funcionario = $funcionario->getId_funcionario();
        $sexo = $funcionario->getSexo();
        $email = $funcionario->getEmail();
        $telefone = $funcionario->getTelefone();
        $nascimento = $funcionario->getDataNascimento();
        $sangue = $funcionario->getTipoSanguineo();
        $cns = $funcionario->getCns();

        $stmt->bindParam(':nome', $nome);
        $stmt->bindParam(':sobrenome', $sobrenome);
        $stmt->bindParam(':id_funcionario', $id_funcionario);
        $stmt->bindParam(':sexo', $sexo);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':telefone', $telefone);
        $stmt->bindParam(':data_nascimento', $nascimento);
        $stmt->bindParam(':tipo_sanguineo', $sangue);
        $stmt->bindValue(':cns', $cns);
        $stmt->execute();
    }

    public function alterarImagem($id_funcionario, $imagem)
    {
        $imagem = base64_encode($imagem);

        $sql = "
            UPDATE pessoa p
            INNER JOIN funcionario f ON f.id_pessoa = p.id_pessoa
            SET p.imagem = :imagem
            WHERE f.id_funcionario = :id_funcionario
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':imagem', $imagem, PDO::PARAM_STR);
        $stmt->bindValue(':id_funcionario', $id_funcionario, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function alterarSenha($id_pessoa, $nova_senha)
    {
        try {
            $sql = 'update pessoa set senha=:nova_senha where id_pessoa=:id_pessoa';

            $sql = str_replace("'", "\'", $sql);

            $stmt = $this->pdo->prepare($sql);

            $stmt = $this->pdo->prepare($sql);

            $stmt->bindParam(':id_pessoa', $id_pessoa);
            $stmt->bindParam(':nova_senha', $nova_senha);
            $stmt->execute();
        } catch (PDOException $e) {
            echo 'Error: <b>  na tabela pessoas = ' . $sql . '</b> <br /><br />' . $e->getMessage();
        }
    }

    public function alterarEndereco($funcionario)
    {
        $sql = 'update pessoa as p inner join funcionario as f on p.id_pessoa=f.id_pessoa set cep=:cep,estado=:estado,cidade=:cidade,bairro=:bairro,logradouro=:logradouro,numero_endereco=:numero_endereco,complemento=:complemento,ibge=:ibge where id_funcionario=:id_funcionario';

        $sql = str_replace("'", "\'", $sql);

        $stmt = $this->pdo->prepare($sql);

        $id_funcionario = $funcionario->getId_funcionario();
        $cep = $funcionario->getCep();
        $estado = $funcionario->getEstado();
        $cidade = $funcionario->getCidade();
        $bairro = $funcionario->getBairro();
        $logradouro = $funcionario->getLogradouro();
        $numero_endereco = $funcionario->getNumeroEndereco();
        $complemento = $funcionario->getComplemento();
        $ibge = $funcionario->getIbge();

        $stmt->bindParam(':id_funcionario', $id_funcionario);
        $stmt->bindParam(':cep', $cep);
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':cidade', $cidade);
        $stmt->bindParam(':bairro', $bairro);
        $stmt->bindParam(':logradouro', $logradouro);
        $stmt->bindParam(':numero_endereco', $numero_endereco);
        $stmt->bindParam(':complemento', $complemento);
        $stmt->bindParam(':ibge', $ibge);
        $stmt->execute();
    }

    public function alterarDocumentacao($funcionario)
    {
        $sql = 'update pessoa as p inner join funcionario as f on p.id_pessoa=f.id_pessoa set registro_geral=:registro_geral,orgao_emissor=:orgao_emissor,data_expedicao=:data_expedicao where id_funcionario=:id_funcionario';

        $sql = str_replace("'", "\'", $sql);
        $stmt = $this->pdo->prepare($sql);

        //$cpf=$funcionario->getCpf();
        $id_funcionario = $funcionario->getId_funcionario();
        $registro_geral = $funcionario->getRegistroGeral();
        $orgao_emissor = $funcionario->getOrgaoEmissor();
        $data_expedicao = $funcionario->getDataExpedicao();
        $data_admissao = $funcionario->getData_admissao();

        // Converte vazio para NULL
        $registro_geral = empty($registro_geral) ? null : $registro_geral;
        $orgao_emissor = empty($orgao_emissor) ? null : $orgao_emissor;
        $data_expedicao = empty($data_expedicao) ? null : $data_expedicao;

        //$stmt->bindParam(':cpf',$cpf);
        $stmt->bindParam(':id_funcionario', $id_funcionario);
        $stmt->bindParam(':registro_geral', $registro_geral);
        $stmt->bindParam(':orgao_emissor', $orgao_emissor);
        $stmt->bindParam(':data_expedicao', $data_expedicao);
        $stmt->execute();
    }

    public function alterarOutros($funcionario)
    {
        try {

            $sql = 'update pessoa as p inner join funcionario as f on p.id_pessoa=f.id_pessoa set f.pis=:pis,f.ctps=:ctps,f.uf_ctps=:uf_ctps,f.numero_titulo=:numero_titulo,f.zona=:zona, f.secao=:secao,f.certificado_reservista_numero=:certificado_reservista_numero,f.certificado_reservista_serie=:certificado_reservista_serie,f.id_situacao=:id_situacao,f.id_cargo=:id_cargo,f.data_admissao=:data_admissao where f.id_funcionario=:id_funcionario';

            $sql = str_replace("'", "\'", $sql);


            $stmt = $this->pdo->prepare($sql);

            $id_funcionario = $funcionario->getId_funcionario();
            $id_cargo = $funcionario->getId_cargo();
            $pis = $funcionario->getPis();
            $ctps = $funcionario->getCtps();
            $uf_ctps = $funcionario->getUf_ctps();
            $numero_titulo = $funcionario->getNumero_titulo();
            $zona = $funcionario->getZona();
            $secao = $funcionario->getSecao();
            $certificado_reservista_numero = $funcionario->getCertificado_reservista_numero();
            $certificado_reservista_serie = $funcionario->getCertificado_reservista_serie();
            $id_situacao = $funcionario->getId_situacao();
            $data_admissao = $funcionario->getData_admissao();

            if ($id_situacao == 2) {
                $id_cargo = 2;
            }
            $stmt->bindParam(':id_funcionario', $id_funcionario);
            $stmt->bindParam(':id_cargo', $id_cargo);
            $stmt->bindParam(':pis', $pis);
            $stmt->bindParam(':ctps', $ctps);
            $stmt->bindParam(':uf_ctps', $uf_ctps);
            $stmt->bindParam(':numero_titulo', $numero_titulo);
            $stmt->bindParam(':zona', $zona);
            $stmt->bindParam(':secao', $secao);
            $stmt->bindParam(':certificado_reservista_numero', $certificado_reservista_numero);
            $stmt->bindParam(':certificado_reservista_serie', $certificado_reservista_serie);
            $stmt->bindParam(':id_situacao', $id_situacao);
            $stmt->bindParam(':data_admissao', $data_admissao);
            $stmt->execute();
        } catch (PDOException $e) {
            echo 'Error: <b>  na tabela pessoas = ' . $sql . '</b> <br /><br />' . $e->getMessage();
        }
    }


    public function listarTodos($situacao)
    {
        $funcionarios = array();

        $consulta = $this->pdo->prepare("SELECT f.id_funcionario, p.nome, p.sobrenome,p.cpf, c.cargo, s.situacoes FROM pessoa p 
            JOIN funcionario f ON p.id_pessoa = f.id_pessoa JOIN cargo c ON c.id_cargo=f.id_cargo JOIN situacao s 
            ON f.id_situacao=s.id_situacao where s.id_situacao =:situacao");
        $consulta->bindParam(':situacao', $situacao);
        $consulta->execute();

        $x = 0;
        while ($linha = $consulta->fetch(PDO::FETCH_ASSOC)) {
            $funcionarios[$x] = array('id_funcionario' => htmlspecialchars($linha['id_funcionario']), 'cpf' => htmlspecialchars($linha['cpf']), 'nome' => htmlspecialchars($linha['nome']), 'sobrenome' => htmlspecialchars($linha['sobrenome']), 'situacao' => htmlspecialchars($linha['situacoes']), 'cargo' => htmlspecialchars($linha['cargo']));
            $x++;
        }

        return $funcionarios;
    }

    public function listarTodos2()
    {
        require_once ROOT . "/dao/memorando/UsuarioDAO.php";
        $usuario = new UsuarioDAO();
        $id_usuario = $usuario->obterUsuario($_SESSION["usuario"])['id_pessoa'];
        $funcionarios = array();

        $consulta = $this->pdo->prepare("SELECT p.id_pessoa, p.nome, p.sobrenome FROM funcionario f INNER JOIN pessoa p ON f.id_pessoa = p.id_pessoa WHERE p.id_pessoa!=:idUsuario");
        $consulta->bindValue(':idUsuario', $id_usuario);
        $consulta->execute();

        $x = 0;
        while ($linha = $consulta->fetch(PDO::FETCH_ASSOC)) {
            $funcionarios[$x] = array('id_pessoa' => htmlspecialchars($linha['id_pessoa']), 'nome' => htmlspecialchars($linha['nome']), 'sobrenome' => htmlspecialchars($linha['sobrenome']));
            $x++;
        }

        return $funcionarios;
    }

    public function listarCPF()
    {
        $cpfs = array();

        $consulta = $this->pdo->query("SELECT f.id_funcionario, p.cpf from pessoa p INNER JOIN funcionario f ON(p.id_pessoa=f.id_pessoa)");
        $x = 0;
        while ($linha = $consulta->fetch(PDO::FETCH_ASSOC)) {
            $cpfs[$x] = array('cpf' => $linha['cpf'], 'id' => $linha['id_funcionario']);
            $x++;
        }

        return $cpfs;
    }

    public function listarDependentes(int $idFuncionario): array
    {
        $sql = 'SELECT
            fdep.id_dependente AS id_dependente,
            p.nome AS nome,
            p.sobrenome AS sobrenome,
            p.cpf AS cpf,
            par.descricao AS parentesco
        FROM funcionario_dependentes fdep
        LEFT JOIN pessoa p
            ON p.id_pessoa = fdep.id_pessoa
        INNER JOIN funcionario f
            ON f.id_funcionario = fdep.id_funcionario
        LEFT JOIN funcionario_dependente_parentesco par
            ON par.id_parentesco = fdep.id_parentesco
        WHERE fdep.id_funcionario = :id_funcionario';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_funcionario', $idFuncionario, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarFiliacoesSemDependentes(int $idFuncionario): array
    {
        $sql = 'SELECT fi.id_parentesco,
                    fi.id_filiado,
                    par.descricao AS parentesco,
                    p.sexo AS genero,
                    p.cpf,
                    p.nome,
                    p.sobrenome,
                    p.email,
                    p.telefone,
                    p.data_nascimento,
                    p.cep,
                    p.estado,
                    p.cidade,
                    p.bairro,
                    p.logradouro,
                    p.numero_endereco,
                    p.complemento
                FROM filiacao fi
                INNER JOIN funcionario f ON f.id_pessoa = fi.id_pessoa
                INNER JOIN pessoa p ON p.id_pessoa = fi.id_filiado
                INNER JOIN parentesco par ON par.id_parentesco = fi.id_parentesco
                LEFT JOIN funcionario_dependentes fdep ON fdep.id_pessoa = fi.id_filiado AND fdep.id_funcionario = f.id_funcionario
                WHERE f.id_funcionario = :id_funcionario
                AND fdep.id_dependente IS NULL
                ORDER BY par.descricao, p.nome';
                
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_funcionario', $idFuncionario, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //Consultar um utilizando o id
    public function listar($id_funcionario)
    {
        $sql = "SELECT p.imagem,p.nome,p.sobrenome,p.cpf,p.sexo,p.email,p.telefone,p.data_nascimento,p.cep,p.ibge,p.estado,p.cidade,p.bairro,p.logradouro,p.numero_endereco,p.complemento,p.ibge,p.registro_geral,p.orgao_emissor,p.data_expedicao,p.tipo_sanguineo,p.cns,f.id_funcionario,f.data_admissao,f.pis,f.ctps,f.uf_ctps,f.numero_titulo,f.zona,f.secao,f.certificado_reservista_numero,f.certificado_reservista_serie,s.id_situacao,s.situacoes,c.id_cargo,c.cargo,qh.escala,qh.tipo,qh.carga_horaria,qh.entrada1,qh.saida1,qh.entrada2,qh.saida2,qh.total,qh.dias_trabalhados,qh.folga
            FROM pessoa p 
            INNER JOIN funcionario f ON p.id_pessoa = f.id_pessoa 
            LEFT JOIN quadro_horario_funcionario qh ON qh.id_funcionario = f.id_funcionario 
            LEFT JOIN situacao s ON s.id_situacao = f.id_situacao 
            LEFT JOIN cargo c ON c.id_cargo = f.id_cargo 
            WHERE f.id_funcionario = :id_funcionario";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id_funcionario', $id_funcionario);

        $stmt->execute();
        $funcionario = array();

        while ($linha = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $funcionario[] = array('imagem' => $linha['imagem'], 'cpf' => $linha['cpf'], 'nome' => $linha['nome'], 'sobrenome' => $linha['sobrenome'], 'sexo' => $linha['sexo'], 'data_nascimento' => $this->formatoDataDMY($linha['data_nascimento']), 'registro_geral' => $linha['registro_geral'], 'orgao_emissor' => $linha['orgao_emissor'], 'data_expedicao' => $this->formatoDataDMY($linha['data_expedicao']), 'tipo_sanguineo' => $linha['tipo_sanguineo'], 'cns' => $linha['cns'], 'email' => $linha['email'], 'telefone' => $linha['telefone'], 'cep' => $linha['cep'], 'estado' => $linha['estado'], 'ibge' => $linha['ibge'], 'cidade' => $linha['cidade'], 'bairro' => $linha['bairro'], 'logradouro' => $linha['logradouro'], 'numero_endereco' => $linha['numero_endereco'], 'complemento' => $linha['complemento'], 'id_funcionario' => $linha['id_funcionario'], 'data_admissao' => $this->formatoDataDMY($linha['data_admissao']), 'pis' => $linha['pis'], 'ctps' => $linha['ctps'], 'uf_ctps' => $linha['uf_ctps'], 'numero_titulo' => $linha['numero_titulo'], 'zona' => $linha['zona'], 'secao' => $linha['secao'], 'certificado_reservista_numero' => $linha['certificado_reservista_numero'], 'certificado_reservista_serie' => $linha['certificado_reservista_serie'], 'id_situacao' => $linha['id_situacao'], 'situacao' => $linha['situacao'], 'escala' => $linha['escala'], 'tipo' => $linha['tipo'], 'carga_horaria' => $linha['carga_horaria'], 'entrada1' => $linha['entrada1'], 'saida1' => $linha['saida1'], 'entrada2' => $linha['entrada2'], 'saida2' => $linha['saida2'], 'total' => $linha['total'], 'dias_trabalhados' => $linha['dias_trabalhados'], 'folga' => $linha['folga'], 'id_cargo' => $linha['id_cargo'], 'cargo' => $linha['cargo']);
        }

        return $funcionario;
    }

    public function listarPessoaExistente($cpf) 
    {
        try {
            $sql = "SELECT id_pessoa,nome,sobrenome,sexo,email,telefone,data_nascimento,cpf,imagem,registro_geral,orgao_emissor,data_expedicao FROM `pessoa` WHERE cpf = :cpf";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':cpf', $cpf);
            $stmt->execute();
            $funcionario = array();

            while ($linha = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $funcionario[] = array('imagem' => $linha['imagem'], 'id_pessoa' => $linha['id_pessoa'], 'cpf' => $linha['cpf'], 'nome' => $linha['nome'], 'sobrenome' => $linha['sobrenome'], 'sexo' => $linha['sexo'], 'data_nascimento' => $this->formatoDataDMY($linha['data_nascimento']), 'registro_geral' => $linha['registro_geral'], 'orgao_emissor' => $linha['orgao_emissor'], 'data_expedicao' => $this->formatoDataDMY($linha['data_expedicao']), 'email' => $linha['email'], 'telefone' => $linha['telefone']);
            }
        } catch (PDOException $e) {
            echo 'Error: ' . $e->getMessage();
        }
        return json_encode($funcionario);
    }

    public function retornaId($cpf)
    {
        try {

            $sql = "SELECT f.id_funcionario FROM pessoa p INNER JOIN funcionario f ON p.id_pessoa = f.id_pessoa WHERE p.cpf = :cpf";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':cpf', $cpf);

            $stmt->execute();
            while ($linha = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $idFuncionario = $linha['id_funcionario'];
            }
        } catch (PDOException $e) {
            echo 'Error: ' . $e->getMessage();
        }

        return $idFuncionario;
    }

    public function getSenhaByIdPessoa(int $idPessoa)
    {
        $stmt = $this->pdo->prepare("SELECT senha FROM pessoa where id_pessoa=:idPessoa");
        $stmt->bindValue(':idPessoa', $idPessoa, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC)['senha'];
    }

    public function listarPessoasComCargo($situacao)
    {
        $pessoas = array();

        $sql = "
            SELECT f.id_funcionario, NULL AS id_voluntario,
                   p.nome, p.sobrenome, p.cpf, c.cargo, s.situacoes 
            FROM pessoa p 
            JOIN funcionario f ON p.id_pessoa = f.id_pessoa 
            JOIN cargo c ON c.id_cargo = f.id_cargo 
            JOIN situacao s ON f.id_situacao = s.id_situacao 
            WHERE s.id_situacao = :situacao
            UNION
            SELECT NULL, v.id_voluntario,
                   p.nome, p.sobrenome, p.cpf, c.cargo, s.situacoes 
            FROM pessoa p 
            JOIN voluntario v ON p.id_pessoa = v.id_pessoa 
            JOIN cargo c ON c.id_cargo = v.id_cargo 
            JOIN situacao s ON v.id_situacao = s.id_situacao 
            WHERE s.id_situacao = :situacao
        ";

        $consulta = $this->pdo->prepare($sql);
        $consulta->bindParam(':situacao', $situacao);
        $consulta->execute();

        while ($linha = $consulta->fetch(PDO::FETCH_ASSOC)) {
            $pessoas[] = array(
                'id_funcionario' => $linha['id_funcionario'] !== null ? htmlspecialchars($linha['id_funcionario']) : null,
                'id_voluntario' => $linha['id_voluntario'] !== null ? htmlspecialchars($linha['id_voluntario']) : null,
                'cpf' => htmlspecialchars($linha['cpf']),
                'nome' => htmlspecialchars($linha['nome']),
                'sobrenome' => htmlspecialchars($linha['sobrenome']),
                'situacao' => htmlspecialchars($linha['situacoes']),
                'cargo' => htmlspecialchars($linha['cargo']),
            );
        }

        return $pessoas;
    }
}
