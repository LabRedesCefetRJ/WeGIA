<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';

if (session_status() === PHP_SESSION_NONE) {
    iniciarSessaoWeb();
}

require_once ROOT . '/classes/Pessoa.php';
require_once ROOT . '/dao/PessoaDAO.php';
require_once ROOT . '/dao/ProcessoAceitacaoDAO.php';
require_once ROOT . '/classes/Util.php';
require_once ROOT . '/dao/Conexao.php';
require_once ROOT . '/html/geral/msg.php';

/*id_status definidos no insert inicial de pa_status (wegia001.sql):
    1 => 'Em Andamento'
    2 => 'Concluído'
    3 => 'Cancelado'
    4 => 'Aguardando Aprovação'
*/
const id_statusConcluido = 2;

class ProcessoAceitacaoControle
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        isset($pdo) ? $this->pdo = $pdo : $this->pdo = Conexao::connect();
    }
    public function atualizarStatus()
    {
        $idProcesso = (int)($_POST['id_processo'] ?? 0);
        $idStatus   = (int)($_POST['id_status'] ?? 0);
        $descricao  = filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_SPECIAL_CHARS);
        $abrirModalAtendido = ($_POST['abrir_modal_atendido'] ?? '') === '1';

        if ($idProcesso <= 0 || $idStatus <= 0) {
            $_SESSION['mensagem_erro'] = 'Processo ou status inválido.';
            header("Location: ../html/atendido/processo_aceitacao.php");
            exit();
        }

        try {
            $dao = new ProcessoAceitacaoDAO($this->pdo);

            if ($descricao === null) {
                $dao->atualizarStatus($idProcesso, $idStatus);
            } else {
                $dao->alterar($idProcesso, $idStatus, $descricao);
            }

            $_SESSION['msg'] = 'Status do processo atualizado com sucesso.';
            
            if ($abrirModalAtendido && $idStatus === id_statusConcluido && $dao->getIdAtendido($idProcesso) === false) {
                $resumo = $dao->buscarResumoPorId($idProcesso);
                if ($resumo) {
                    $_SESSION['modal_cadastrar_atendido'] = [
                        'id_processo' => (int)$resumo['id'],
                        'nome'        => trim($resumo['nome'] . ' ' . $resumo['sobrenome']),
                    ];
                }
            }

            header("Location: ../html/atendido/processo_aceitacao.php?status-processo=" . htmlspecialchars($idStatus));
            exit();
        } catch (Exception $e) {
            setSessionMsg($e->getMessage(), 'err');
            header("Location: ../html/atendido/processo_aceitacao.php");
            exit();
        }
    }

    public function incluir()
    {
        try {
            $idPessoaPost = $this->getPostValue('id_pessoa_atendido');
            $idPessoaPost = ($idPessoaPost !== null && trim((string)$idPessoaPost) !== '') ? filter_var($idPessoaPost, FILTER_VALIDATE_INT): null;
            if ($idPessoaPost !== null && ($idPessoaPost === false || $idPessoaPost <= 0)) {
                throw new InvalidArgumentException('ID do atendido inválido.', 400);
            }
            $cpf = $this->normalizeCpf($this->getPostValue('cpf'));
            $descricao = $this->getPostValue('descricao');
            $email = $this->getPostValue('email', FILTER_SANITIZE_EMAIL);
            $telefone = $this->getPostValue('telefone');
            $cep = $this->getPostValue('cep');
            $rua = $this->getPostValue('rua');
            $bairro = $this->getPostValue('bairro');
            $cidade = $this->getPostValue('cidade');
            $uf = $this->getPostValue('uf');
            $numero = $this->getPostValue('numero_residencia');
            $complemento = $this->getPostValue('complemento');
            $ibge = $this->getPostValue('ibge');
            $status = (int)($_POST['id_status_cadastro'] ?? 1);

            $pessoaDAO = new PessoaDAO($this->pdo);
            $existingPessoa = null;
            if ($idPessoaPost !== null) {
                $existingPessoa = $pessoaDAO->verificarExistenciaPorId($idPessoaPost);

                if ($existingPessoa === null) {
                    throw new InvalidArgumentException(
                        'O atendido informado não foi encontrado.',
                        404
                    );
                }
            } elseif ($cpf !== null && $cpf !== '') {
                $existingPessoa = $pessoaDAO->verificarExistencia($cpf);
            }

            $id_pessoa = $existingPessoa?->getIdpessoa();

            if ($existingPessoa !== null) {
                $id_pessoa = $existingPessoa->getIdpessoa();
                $nome = $existingPessoa->getNome();
                $sobrenome = $existingPessoa->getSobrenome();
                $sexo = $existingPessoa->getSexo();
                $dataNascimento = $existingPessoa->getDataNascimento();
                $email = $existingPessoa->getEmail() ?? '';
                $telefone = $existingPessoa->getTelefone() ?? '';
                $cep = $existingPessoa->getCep() ?? '';
                $rua = $existingPessoa->getLogradouro() ?? '';
                $bairro = $existingPessoa->getBairro() ?? '';
                $cidade = $existingPessoa->getCidade() ?? '';
                $uf = $existingPessoa->getEstado() ?? '';
                $numero = $existingPessoa->getNumeroEndereco() ?? '';
                $complemento = $existingPessoa->getComplemento() ?? '';
                $ibge = $existingPessoa->getIbge() ?? '';
            } else {
                $nome = $this->getPostValue('nome');
                $sobrenome = $this->getPostValue('sobrenome');
                $sexo = $this->getPostValue('sexo');
                $dataNascimento = $this->getPostValue('data_nascimento');
            }

            if (empty($nome) || empty($sobrenome)) {
                throw new InvalidArgumentException('Nome e Sobrenome são obrigatórios.', 400);
            }
            Util::validarNomePessoaOuLancar($nome, 'nome', 400);
            Util::validarNomePessoaOuLancar($sobrenome, 'sobrenome', 400);

            if ($cpf !== null && !Util::validarCPF($cpf)) {
                throw new InvalidArgumentException('CPF inválido. Verifique o número informado.', 400);
            }

            if ($dataNascimento !== null) {
                $this->validarDataNascimento($dataNascimento);
            }
            $this->validarEmail($email);
            $this->validarTelefone($telefone); 
            $cep = $this->validarCep($cep);
            $this->validarEndereco([
                'cep' => $cep,
                'rua' => $rua,
                'bairro' => $bairro,
                'cidade' => $cidade,
                'uf' => $uf,
                'numero_residencia' => $numero,
                'complemento' => $complemento,
                'ibge' => $ibge,
            ]);

            $processoDAO = new ProcessoAceitacaoDAO($this->pdo);

            if (isset($id_pessoa)) {
                $processoExistente = $processoDAO->buscarProcessoAtivoPorPessoa($id_pessoa);
                if ($processoExistente !== null) {
                    throw new InvalidArgumentException(
                        "Já existe um processo de aceitação associado a essa pessoa, não é permitido cadastrar um novo processo.",409);
                }
            }

            $this->pdo->beginTransaction();

            if ($id_pessoa === null) {
                $nome = $this->getPostValue('nome');
                $sobrenome = $this->getPostValue('sobrenome');
                $sexo = $this->getPostValue('sexo');
                $dataNascimento = $this->getPostValue('data_nascimento');

                $id_pessoa = $pessoaDAO->inserirPessoa(
                    $cpf,
                    $nome,
                    $sobrenome,
                    $email,
                    $telefone,
                    $cep,
                    $rua,
                    $bairro,
                    $cidade,
                    $uf,
                    $numero,
                    $complemento,
                    $ibge,
                    $sexo,
                    $dataNascimento
                );
            }

            $resultado = $processoDAO->criarProcessoInicial($id_pessoa, $status, $descricao);
            if (!$resultado || $resultado <= 0) {
                throw new Exception('Erro ao cadastrar processo de aceitação no servidor.', 500);
            }

            $this->pdo->commit();

            $_SESSION['msg'] = 'Processo cadastrado com sucesso!';
            header('Location: ../html/atendido/processo_aceitacao.php');
            exit();
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            $mensagem = $e instanceof PDOException ? 'Erro ao manipular o banco de dados da aplicação.' : $e->getMessage();
            setSessionFormData($_POST);
            setSessionFormErrorFromMessage($mensagem, $e->getCode() === 409 ? 'cpf' : 'global');
            setSessionOpenModal('modalNovoProcesso');
            setSessionMsg($mensagem, 'err');

            header('Location: ../html/atendido/processo_aceitacao.php');
            exit();
        }
    }

    private function getPostValue(string $name, int $filter = FILTER_SANITIZE_SPECIAL_CHARS): ?string
    {
        $value = filter_input(INPUT_POST, $name, $filter);

        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        return $value === '' ? null : $value;
    }

    private function normalizeCpf(?string $cpf): ?string
    {
        if ($cpf === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $cpf);
        if ($digits === ''){
            return null;
        }

        if (strlen($digits) === 11) {
            return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $digits);
        }
        
        return $digits;
    }

    private function validarTelefone(?string $telefone): void
    {
        $telefone = trim((string) $telefone);

        if ($telefone === '' || strtolower($telefone) === 'null') {
            return;
        }

        $digits = preg_replace('/\D+/', '', $telefone);

        if (!preg_match('/^\d{10,11}$/', $digits)) {
            throw new InvalidArgumentException(
                'Telefone inválido. Informe DDD + número, com 10 ou 11 dígitos.',
                400
            );
        }
    }

    private function validarEmail(?string $email): void
    {
        if ($email == null ) {
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('E-mail inválido. Verifique o endereço informado.', 400);
        }
    }

    private function validarCep(?string $cep): ?string
    {
        if ($cep == null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $cep);
        if (!preg_match('/^\d{8}$/', $digits)) { 
            throw new InvalidArgumentException('CEP inválido. Use o formato 00000-000.', 400);
        }

        return substr($digits, 0, 5) . '-' . substr($digits, 5);
    }

    private function validarDataNascimento(string $data): void
    {
        $d = DateTime::createFromFormat('Y-m-d', $data);
        if (!$d || $d->format('Y-m-d') !== $data) {
            throw new InvalidArgumentException('Data de nascimento em formato inválido.', 400);
        }
        if ($d > new DateTime()) {
            throw new InvalidArgumentException('A data de nascimento não pode ser no futuro.', 400);
        }
    }

    private function validarEndereco(array $endereco): void
    {
        $anyAddressField = false;
        foreach ($endereco as $value) {
            if (!empty($value)) {
                $anyAddressField = true;
                break;
            }
        }

        if (!$anyAddressField) {
            return;
        }

        $requiredFields = ['rua', 'bairro', 'cidade', 'uf'];
        foreach ($requiredFields as $field) {
            if (empty($endereco[$field])) {
                throw new InvalidArgumentException('Informe o endereço completo ou deixe todos os campos de endereço em branco.', 400);
            }
        }
    }

    public function criarAtendidoProcesso()
    {
        $idProcesso = (int)($_GET['id_processo'] ?? 0);

        if ($idProcesso <= 0) {
            $_SESSION['mensagem_erro'] = 'Processo inválido.';
            header("Location: ../html/atendido/processo_aceitacao.php");
            exit;
        }

        try {
            $dao = new ProcessoAceitacaoDAO($this->pdo);

            $procConcluido = $dao->buscarPorIdConcluido($idProcesso);
            if (!$procConcluido) {
                $_SESSION['mensagem_erro'] = 'Não é possível criar atendido: Processo ainda não foi concluído.';
                header("Location: ../html/atendido/processo_aceitacao.php");
                exit;
            }

            header(
                "Location: ../controle/control.php?nomeClasse=AtendidoControle&metodo=incluirExistenteDoProcesso"
                    . "&id_processo=" . $idProcesso
                    . "&intTipo=1&intStatus=1"
            );
            exit;
        } catch (Exception $e) {
            setSessionMsg($e->getMessage(), 'err');
            header("Location: ../html/atendido/processo_aceitacao.php");
            exit;
        }
    }

    public function getStatusDoProcesso()
    {
        $idProcesso = filter_input(INPUT_GET, 'id_processo', FILTER_SANITIZE_NUMBER_INT);

        try {
            if (!$idProcesso || $idProcesso < 1)
                throw new InvalidArgumentException('O id de um processo não pode ser menor que 1.', 412);

            $processoDao = new ProcessoAceitacaoDAO($this->pdo);

            $idStatus = $processoDao->getStatusDoProcesso($idProcesso);

            if ($idStatus === false) {
                echo json_encode([
                    "success" =>  false
                ]);
                exit();
            }

            echo json_encode([
                "success" =>  true,
                "id_status" => $idStatus
            ]);
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function getPessoaPorCpf()
    {
        $cpf = filter_input(INPUT_GET, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS);

        try {
            if (!$cpf) {
                throw new InvalidArgumentException('CPF não informado.', 400);
            }

            $cpf = $this->normalizeCpf($cpf);
            if ($cpf === null || !Util::validarCPF($cpf)) {
                throw new InvalidArgumentException('CPF inválido.', 400);
            }

            $pessoaDao = new PessoaDAO($this->pdo);
            $existingPessoa = $pessoaDao->verificarExistencia($cpf);

            if ($existingPessoa === null) {
                echo json_encode(['success' => false, 'erro' => 'CPF não encontrado.']);
                exit();
            }

            echo json_encode([
                'success' => true,
                'pessoa' => [
                    'cpf' => $existingPessoa->getCpf(),
                    'nome' => $existingPessoa->getNome(),
                    'sobrenome' => $existingPessoa->getSobrenome(),
                    'sexo' => $existingPessoa->getSexo(),
                    'data_nascimento' => $existingPessoa->getDataNascimento(),
                    'email' => $existingPessoa->getEmail(),
                    'telefone' => $existingPessoa->getTelefone(),
                    'cep' => $existingPessoa->getCep(),
                    'logradouro' => $existingPessoa->getLogradouro(),
                    'numero_endereco' => $existingPessoa->getNumeroEndereco(),
                    'bairro' => $existingPessoa->getBairro(),
                    'cidade' => $existingPessoa->getCidade(),
                    'estado' => $existingPessoa->getEstado(),
                    'complemento' => $existingPessoa->getComplemento(),
                    'ibge' => $existingPessoa->getIbge()
                ]
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'erro' => $e->getMessage()]);
        }
    }
    
    public function buscarPessoaPorId()
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

            if ($id === false || $id === null || $id <= 0) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'O id de pessoa é inválido ou não foi informado.'
                ]);
                return;
            }

            $pessoaDAO = new PessoaDAO($this->pdo);
            $pessoa = $pessoaDAO->verificarExistenciaPorId($id);

            if ($pessoa === null) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'error' => 'Pessoa não encontrada.'
                ]);
                return;
            }

            // Retornar no formato esperado pelo JavaScript
            echo json_encode([
                'success' => true,
                'pessoa' => $pessoa
            ]);

        }catch (Exception $e) {
            Util::tratarException($e);
        }
    }
    

    public function getPessoaDoProcesso()
    {
        $idProcesso = filter_input(INPUT_GET, 'id_processo', FILTER_SANITIZE_NUMBER_INT);
        
        try {
            if (!$idProcesso || $idProcesso < 1) {
                echo json_encode(["success" => false, "erro" => "ID de processo inválido."]);
                exit();
            }
            
            $processoDao = new ProcessoAceitacaoDAO($this->pdo);
            $idPessoa = $processoDao->getIdPessoaByProcesso($idProcesso);
            
            if (!$idPessoa) {
                echo json_encode(["success" => false, "erro" => "Pessoa não encontrada para este processo."]);
                exit();
            }
            
            $pessoaDao = new PessoaDAO($this->pdo);
            $pessoa = $pessoaDao->buscarPessoaPorId($idPessoa);
            
            if (!$pessoa) {
                echo json_encode(["success" => false, "erro" => "Dados da pessoa não encontrados."]);
                exit();
            }
            
            echo json_encode(["success" => true, "pessoa" => $pessoa]);
        } catch (Exception $e) {
            echo json_encode(["success" => false, "erro" => $e->getMessage()]);
        }
    }

    public function editarPerfil()
    {
        try {
            $idProcesso = (int)($this->getPostValue('id_processo', FILTER_SANITIZE_NUMBER_INT) ?? 0);
            
            if ($idProcesso <= 0) {
                throw new InvalidArgumentException('ID de processo inválido.', 400);
            }
            
            $nome = $this->getPostValue('nome');
            $sobrenome = $this->getPostValue('sobrenome');
            $sexo = $this->getPostValue('sexo');
            $dataNascimento = $this->getPostValue('data_nascimento');
            $cpf = $this->normalizeCpf($this->getPostValue('cpf'));
            $email = $this->getPostValue('email', FILTER_SANITIZE_EMAIL);
            $telefone = $this->getPostValue('telefone');
            $cep = $this->getPostValue('cep');
            $rua = $this->getPostValue('rua');
            $bairro = $this->getPostValue('bairro');
            $cidade = $this->getPostValue('cidade');
            $uf = $this->getPostValue('uf');
            $numero = $this->getPostValue('numero_residencia');
            $complemento = $this->getPostValue('complemento');
            $ibge = $this->getPostValue('ibge');

            if (empty($nome) || empty($sobrenome)) {
                throw new InvalidArgumentException('Nome e Sobrenome são obrigatórios.', 400);
            }
            Util::validarNomePessoaOuLancar($nome, 'nome', 400);
            Util::validarNomePessoaOuLancar($sobrenome, 'sobrenome', 400);

            if ($cpf !== null && !Util::validarCPF($cpf)) {
                throw new InvalidArgumentException('CPF inválido. Verifique o número informado.', 400);
            }

            if ($dataNascimento !== null) {
                $this->validarDataNascimento($dataNascimento);
            }
            $this->validarEmail($email);
            $this->validarTelefone($telefone);
            $cep = $this->validarCep($cep);
            $this->validarEndereco([
                'cep' => $cep,
                'rua' => $rua,
                'bairro' => $bairro,
                'cidade' => $cidade,
                'uf' => $uf,
                'numero_residencia' => $numero,
                'complemento' => $complemento,
                'ibge' => $ibge,
            ]);

            $processoDAO = new ProcessoAceitacaoDAO($this->pdo);
            $idPessoa = $processoDAO->getIdPessoaByProcesso($idProcesso);
            
            if (!$idPessoa) {
                throw new Exception('Pessoa não encontrada para este processo.', 404);
            }

            if ($cpf !== null) {
                $stmt = $this->pdo->prepare("SELECT id_pessoa FROM pessoa WHERE cpf = ? AND id_pessoa != ?");
                $stmt->execute([$cpf, $idPessoa]);

                if ($stmt->fetchColumn() !== false) {
                    throw new InvalidArgumentException('CPF já cadastrado no sistema para outra pessoa.', 400);
                }
            }

            $dadosPessoa = [
                'nome' => $nome,
                'sobrenome' => $sobrenome,
                'sexo' => $sexo,
                'data_nascimento' => empty($dataNascimento) ? null : $dataNascimento,
                'cpf' => $cpf,
                'email' => $email,
                'telefone' => $telefone,
                'cep' => $cep,
                'logradouro' => $rua,
                'bairro' => $bairro,
                'cidade' => $cidade,
                'estado' => $uf,
                'numero_endereco' => $numero,
                'complemento' => $complemento,
                'ibge' => $ibge
            ];

            $pessoaDAO = new PessoaDAO($this->pdo);
            $sucesso = $pessoaDAO->atualizarPessoa($idPessoa, $dadosPessoa);
            
            if ($sucesso === false) {
                throw new Exception('Erro ao atualizar os dados da pessoa.', 500);
            }

            $_SESSION['msg'] = 'Perfil editado com sucesso!';
            header('Location: ../html/atendido/processo_aceitacao.php');
            exit();
        } catch (Exception $e) {
            $mensagem = $e instanceof PDOException ? 'Erro ao manipular o banco de dados da aplicação.' : $e->getMessage();
            setSessionFormData($_POST);
            setSessionFormErrorFromMessage($mensagem);
            setSessionOpenModal('modalEditarPerfil');
            setSessionMsg($mensagem, 'err');

            header('Location: ../html/atendido/processo_aceitacao.php');
            exit();
        }
    }

    public function getDescricaoProcesso(int $idProcesso): ?string
    {
        try {
            $dao = new ProcessoAceitacaoDAO($this->pdo);
            return $dao->getDescricaoProcesso($idProcesso);
        } catch (PDOException $e) {
            error_log('Erro ao buscar descrição do processo de aceitação: ' . $e->getMessage());
            setSessionMsg('Erro ao manipular o banco de dados da aplicação.', 'err');
            return null;
        } catch (Exception $e) {
            error_log('Erro ao buscar descrição do processo de aceitação: ' . $e->getMessage());
            setSessionMsg($e->getMessage(), 'err');
            return null;
        }
    }
}
