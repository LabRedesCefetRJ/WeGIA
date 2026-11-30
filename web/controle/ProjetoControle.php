<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
if (session_status() === PHP_SESSION_NONE)
    session_start();

require_once ROOT . "/dao/ProjetoDAO.php";
require_once ROOT . "/classes/projetos/Projeto.php";
require_once ROOT . "/classes/projetos/CatalogoProjeto.php";
require_once ROOT . "/classes/Util.php";
require_once ROOT . "/classes/Csrf.php";
require_once ROOT . "/controle/FuncionarioControle.php";
require_once ROOT . "/html/permissao/permissao.php";

/**
 * Padrão de resposta das requisições AJAX deste controller:
 * - sucesso: HTTP 200 com o JSON do método;
 * - erro: lança InvalidArgumentException('mensagem', código HTTP) e o catch chama
 *   Util::tratarException(), que responde {"erro": "mensagem"} com o código certo
 *   (403 CSRF, 404 não encontrado, 409 conflito, 422 dado inválido, 500 erro interno).
 */
class ProjetoControle
{
    private const ERRO_INTERNO = 'Ocorreu um erro interno. Tente novamente.';

    private $projetoDAO;
    private $projetoClasse;

    public function __construct()
    {
        $this->projetoDAO    = new ProjetoDAO();
        $this->projetoClasse = new ProjetoClasse();
    }

    public function obterTipos(): array
    {
        return $this->projetoDAO->listarTiposProjeto();
    }

    public function obterLocais(): array
    {
        return $this->projetoDAO->listarLocaisProjeto();
    }

    public function obterStatus(): array
    {
        return $this->projetoDAO->listarStatusProjeto();
    }

    // ================== LISTAS DE APOIO (tela html/projetos/itens_projeto.php e modal do "+") ==================
    // Status, tipo e local de projeto, status do atendido no projeto e função da equipe (CatalogoProjeto).

    /** Escrita nas listas exige POST e gravar no recurso 81 (Projetos), como o cadastro de projeto. */
    private function exigirEscritaLista(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST')
            throw new InvalidArgumentException('Método não permitido.', 405);

        exigirPermissao($_SESSION['id_pessoa'], 81, 3);
    }

    /**
     * Valida o texto do item. Ele é gravado com FILTER_SANITIZE_SPECIAL_CHARS, como sempre foi,
     * porque as telas de projetos montam o HTML com esse valor.
     */
    private function exigirDescricaoItem(array $lista, $valor): string
    {
        $descricao = Util::exigirTexto(
            filter_var(is_string($valor) ? $valor : '', FILTER_SANITIZE_SPECIAL_CHARS),
            'Informe ' . $lista['artigo'] . ' ' . $lista['singular'] . '.'
        );

        if (mb_strlen($descricao) > $lista['tamanho'])
            throw new InvalidArgumentException('O texto é muito longo (máximo de ' . $lista['tamanho'] . ' caracteres).', 422);

        return $descricao;
    }

    private function exigirDescricaoNova(array $lista, string $descricao, ?int $ignorarId = null): void
    {
        if ($this->projetoDAO->itemComDescricaoExiste($lista, $descricao, $ignorarId))
            throw new InvalidArgumentException('Já existe ' . ($lista['artigo'] === 'a' ? 'uma' : 'um') . ' ' . $lista['singular'] . ' com esse nome.', 409);
    }

    private function exigirItemExistente(array $lista, int $id): void
    {
        if (!$this->projetoDAO->itemExiste($lista, $id))
            throw new InvalidArgumentException(ucfirst($lista['singular']) . ' não ' . ($lista['artigo'] === 'a' ? 'encontrada' : 'encontrado') . '.', 404);
    }

    private function exigirItemAlteravel(array $lista, int $id, string $acao): void
    {
        if (in_array($id, $lista['protegidos'], true))
            throw new InvalidArgumentException('Este item é usado pelo sistema e não pode ser ' . $acao . '.', 409);
    }

    /** Cadastra um item (JSON ou formulário: lista, descricao). Responde o item novo. */
    public function adicionarItem()
    {
        try {
            $dados = $this->obterDadosRequisicao();
            Csrf::exigirToken($dados['csrf_token'] ?? null);
            $this->exigirEscritaLista();
            $lista = CatalogoProjeto::obter($dados['lista'] ?? null);
            $descricao = $this->exigirDescricaoItem($lista, $dados['descricao'] ?? '');
            $this->exigirDescricaoNova($lista, $descricao);

            $id = $this->projetoDAO->adicionarItem($lista, $descricao);
            Util::responderJson(['sucesso' => true, 'novo' => ['id' => $id, 'descricao' => $descricao]]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    /** Renomeia um item (POST lista, id, descricao). */
    public function renomearItem()
    {
        try {
            $dados = $this->obterDadosRequisicao();
            Csrf::exigirToken($dados['csrf_token'] ?? null);
            $this->exigirEscritaLista();
            $lista = CatalogoProjeto::obter($dados['lista'] ?? null);
            $id = Util::exigirId($dados['id'] ?? null, 'Item inválido.');
            $this->exigirItemExistente($lista, $id);
            $this->exigirItemAlteravel($lista, $id, 'renomeado');
            $descricao = $this->exigirDescricaoItem($lista, $dados['descricao'] ?? '');
            $this->exigirDescricaoNova($lista, $descricao, $id);

            $this->projetoDAO->renomearItem($lista, $id, $descricao);
            Util::responderJson(['success' => true]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    /** Exclui um item que não está em uso (POST lista, id). */
    public function removerItem()
    {
        try {
            $dados = $this->obterDadosRequisicao();
            Csrf::exigirToken($dados['csrf_token'] ?? null);
            $this->exigirEscritaLista();
            $lista = CatalogoProjeto::obter($dados['lista'] ?? null);
            $this->excluirItem($lista, Util::exigirId($dados['id'] ?? null, 'Item inválido.'));
            Util::responderJson(['success' => true]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    private function excluirItem(array $lista, int $id): void
    {
        $this->exigirItemExistente($lista, $id);
        $this->exigirItemAlteravel($lista, $id, 'excluído');

        if ($this->projetoDAO->itemEmUso($lista, $id))
            throw new InvalidArgumentException('Não é possível excluir: ' . $lista['artigo'] . ' ' . $lista['singular'] . ' está em uso em ' . $lista['rotuloUso'] . '.', 409);

        $this->projetoDAO->removerItem($lista, $id);
    }

    /** Exclusão de status pelo filtro de html/projetos/informacao_projeto.php (POST id_status). */
    public function removerStatus()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $this->exigirEscritaLista();
            $this->excluirItem(CatalogoProjeto::obter('status'), Util::exigirId($_POST['id_status'] ?? null, 'Status inválido'));
            Util::responderJson(['success' => true, 'status' => $this->projetoDAO->listarStatusProjeto()]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    private function obterDadosRequisicao(): array
    {
        $contentType = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';
        $isJson      = strpos($contentType, 'application/json') !== false;

        if ($isJson) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);

            if (!is_array($data)) {
                throw new InvalidArgumentException('Dados inválidos.', 400);
            }

            return $data;
        }

        return $_POST;
    }

    private function validarDadosProjeto(array $dados): void
    {
        $nome        = trim(filter_var($dados['nome_projeto'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS));
        $descricao   = trim(filter_var($dados['descricao_projeto'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS));
        $id_tipo     = filter_var($dados['tipo_projeto'] ?? null, FILTER_SANITIZE_NUMBER_INT);
        $id_local    = filter_var($dados['local_projeto'] ?? null, FILTER_SANITIZE_NUMBER_INT);
        $id_status   = filter_var($dados['status_projeto'] ?? null, FILTER_SANITIZE_NUMBER_INT);
        $data_inicio = filter_var($dados['data_inicio'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
        $data_fim    = filter_var($dados['data_fim'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);

        if (empty($nome) || strlen($nome) < 3)
            throw new InvalidArgumentException('Nome não informado ou inválido.', 422);

        $this->exigirTamanho($nome, 150, 'O nome do projeto');

        if (!$id_tipo || $id_tipo < 1)
            throw new InvalidArgumentException('Tipo de projeto não informado ou inválido.', 422);

        if (!$id_local || $id_local < 1)
            throw new InvalidArgumentException('Local não informado ou inválido.', 422);

        if (!$id_status || $id_status < 1)
            throw new InvalidArgumentException('Status não informado ou inválido.', 422);

        if (empty($data_inicio))
            throw new InvalidArgumentException('Data de início não informada.', 422);

        $dataInicio = DateTime::createFromFormat('Y-m-d', $data_inicio);
        if (!$dataInicio)
            throw new InvalidArgumentException('Data de início inválida.', 422);

        if (!empty($data_fim)) {
            $dataFim = DateTime::createFromFormat('Y-m-d', $data_fim);
            if (!$dataFim)
                throw new InvalidArgumentException('Data de término inválida.', 422);
            if ($dataFim < $dataInicio)
                throw new InvalidArgumentException('Data de fim não pode ser anterior à data de início.', 422);
        } else {
            $data_fim = null;
        }

        $this->projetoClasse->setNome($nome);
        $this->projetoClasse->setDescricao($descricao ?? '');
        $this->projetoClasse->setIdTipo($id_tipo);
        $this->projetoClasse->setIdLocal($id_local);
        $this->projetoClasse->setIdStatus($id_status);
        $this->projetoClasse->setDataInicio($data_inicio);
        $this->projetoClasse->setDataFim($data_fim);
    }

    public function incluir()
    {
        try {
            $dados = $this->obterDadosRequisicao();
            Csrf::exigirToken($dados['csrf_token'] ?? null);

            $this->validarDadosProjeto($dados);

            $this->projetoDAO->adicionarProjeto(
                $this->projetoClasse->getNome(),
                $this->projetoClasse->getDescricao(),
                $this->projetoClasse->getIdTipo(),
                $this->projetoClasse->getIdLocal(),
                $this->projetoClasse->getIdStatus(),
                $this->projetoClasse->getDataInicio(),
                $this->projetoClasse->getDataFim()
            );

            Util::responderJson(['sucesso' => true, 'mensagem' => 'Projeto cadastrado com sucesso!']);
        } catch (Exception $e) {
            Util::tratarException($e, 'Não foi possível cadastrar o projeto. Tente novamente.');
        }
    }

    public function listarTodos()
    {
        try {
            $projetos             = $this->projetoDAO->listarTodos();
            $_SESSION['projetos'] = json_encode($projetos);
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function listarUm()
    {
        $nextPage     = trim(filter_input(INPUT_GET, 'nextPage', FILTER_SANITIZE_URL));
        $host         = strtolower(parse_url(WWW, PHP_URL_HOST));
        $nextPageHost = strtolower(parse_url($nextPage, PHP_URL_HOST));

        if ($nextPageHost !== null && $nextPageHost !== '' && $nextPageHost !== $host)
            throw new InvalidArgumentException('Redirecionamento externo não permitido.', 400);

        $idProjeto = filter_input(INPUT_GET, 'id_projeto', FILTER_SANITIZE_NUMBER_INT);

        try {
            if (!$idProjeto || $idProjeto < 1)
                throw new InvalidArgumentException('O id do projeto fornecido é inválido.', 422);

            $projeto = $this->projetoDAO->listarUm($idProjeto);

            if ($projeto) {
                $_SESSION['projeto'] = $projeto;
                header('Location: ' . $nextPage);
                exit();
            } else {
                header('Location: ' . WWW . 'html/projetos/informacao_projeto.php?msg=Projeto não encontrado!');
                exit();
            }
        } catch (Exception $e) {
            Util::tratarException($e);
        }
    }

    public function alterarProjeto()
    {
        try {
            $dados = $this->obterDadosRequisicao();
            Csrf::exigirToken($dados['csrf_token'] ?? null);

            $id_projeto = Util::exigirId($dados['id_projeto'] ?? null, 'ID do projeto inválido.');

            $this->validarDadosProjeto($dados);

            $this->projetoDAO->alterarProjeto(
                $id_projeto,
                $this->projetoClasse->getNome(),
                $this->projetoClasse->getDescricao(),
                $this->projetoClasse->getIdTipo(),
                $this->projetoClasse->getIdLocal(),
                $this->projetoClasse->getIdStatus(),
                $this->projetoClasse->getDataInicio(),
                $this->projetoClasse->getDataFim()
            );

            Util::responderJson(['sucesso' => true, 'mensagem' => 'Projeto alterado com sucesso!']);
        } catch (Exception $e) {
            Util::tratarException($e, 'Não foi possível alterar o projeto. Tente novamente.');
        }
    }

    /**
     * Os textos são gravados com FILTER_SANITIZE_SPECIAL_CHARS, que troca quebras de linha,
     * aspas, & e < > por entidades (ex.: "&#10;"). O limite da coluna vale para o texto já
     * codificado, então a checagem é feita nele: sem ela o banco recusa e a resposta é um 500.
     */
    private function exigirTamanho(string $valorCodificado, int $maximo, string $campo): string
    {
        if (mb_strlen($valorCodificado) > $maximo)
            throw new InvalidArgumentException("$campo passou do limite de $maximo caracteres (quebras de linha, aspas, & e < > ocupam mais de um).", 422);

        return $valorCodificado;
    }

    private function lerJSON(): array
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!is_array($data))
            throw new InvalidArgumentException('JSON inválido.', 400);

        return $data;
    }

    /** Lê os ids de turma opcionais da query string (turma_ids[]). */
    private function turmaIdsDaRequisicao(): array
    {
        if (!isset($_GET['turma_ids']) || !is_array($_GET['turma_ids']))
            return [];

        return array_values(array_filter(array_map('intval', $_GET['turma_ids']), fn($v) => $v > 0));
    }

    // ================== FUNÇÕES PARA EQUIPE ==================

    public function adicionarMembroEquipe()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $projeto_id = Util::exigirId($_POST['projeto_id'] ?? null, 'Projeto inválido');
            $id_pessoa  = Util::exigirId($_POST['funcionario_id'] ?? null, 'Pessoa inválida');
            $id_funcao  = Util::exigirId($_POST['funcao_id'] ?? null, 'Função inválida');

            Util::responderJson(['success' => $this->projetoDAO->adicionarMembroEquipe($projeto_id, $id_pessoa, $id_funcao)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function removerMembroEquipe()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $id         = Util::exigirId($_POST['id'] ?? null, 'ID inválido');
            $projeto_id = Util::exigirId($_POST['projeto_id'] ?? null, 'ID de projeto inválido');

            Util::responderJson(['success' => $this->projetoDAO->removerMembroEquipe($id, $projeto_id)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function listarFuncionariosAtivosAjax()
    {
        try {
            $termo = is_string($_GET['termo'] ?? null) ? trim($_GET['termo']) : '';

            Util::responderJson(['success' => true, 'data' => $this->projetoDAO->listarFuncionariosAtivos($termo !== '' ? $termo : null)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function listarEquipeAjax()
    {
        try {
            $projeto_id = Util::exigirId($_GET['projeto_id'] ?? null, 'Projeto inválido');
            $turma_ids  = $this->turmaIdsDaRequisicao();

            $equipe = !empty($turma_ids)
                ? $this->projetoDAO->listarEquipeProjetoPorTurmas($projeto_id, $turma_ids)
                : $this->projetoDAO->listarEquipeProjeto($projeto_id);

            Util::responderJson(['success' => true, 'data' => $equipe]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function listarUmMembroEquipeAjax()
    {
        try {
            $id     = Util::exigirId($_GET['id'] ?? null, 'ID inválido');
            $membro = $this->projetoDAO->buscarMembroEquipe($id);

            if (!$membro)
                throw new InvalidArgumentException('Membro não encontrado', 404);

            Util::responderJson(['success' => true, 'data' => $membro]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function alterarFuncaoMembroEquipe()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $id         = Util::exigirId($_POST['id'] ?? null, 'ID inválido');
            $projeto_id = Util::exigirId($_POST['projeto_id'] ?? null, 'Projeto inválido');
            $id_funcao  = Util::exigirId($_POST['id_funcao'] ?? null, 'Função inválida');

            Util::responderJson(['success' => $this->projetoDAO->alterarFuncaoMembroEquipe($id, $projeto_id, $id_funcao)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function listarFuncoesAjax()
    {
        try {
            Util::responderJson(['success' => true, 'data' => $this->projetoDAO->listarFuncoesProjeto()]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    // ================== FUNÇÕES PARA ATENDIDOS ==================

    public function listarAtendidosAjax()
    {
        try {
            $termo = is_string($_GET['termo'] ?? null) ? trim($_GET['termo']) : '';

            Util::responderJson(['success' => true, 'data' => $this->projetoDAO->listarTodosAtendidos($termo !== '' ? $termo : null)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function listarAtendidosProjetoAjax()
    {
        try {
            $projeto_id = Util::exigirId($_GET['projeto_id'] ?? null, 'Projeto inválido');
            $turma_ids  = $this->turmaIdsDaRequisicao();

            $atendidos = !empty($turma_ids)
                ? $this->projetoDAO->listarAtendidosProjetoPorTurmas($projeto_id, $turma_ids)
                : $this->projetoDAO->listarAtendidosProjeto($projeto_id);

            Util::responderJson(['success' => true, 'data' => $atendidos]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function listarUmAtendidoProjetoAjax()
    {
        try {
            $id       = Util::exigirId($_GET['id'] ?? null, 'ID inválido');
            $atendido = $this->projetoDAO->buscarAtendidoProjeto($id);

            if (!$atendido)
                throw new InvalidArgumentException('Atendido não encontrado', 404);

            Util::responderJson(['success' => true, 'data' => $atendido]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function listarStatusAtendidosAjax()
    {
        try {
            Util::responderJson(['success' => true, 'data' => $this->projetoDAO->listarStatusAtendidoProjeto()]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function adicionarAtendidoProjeto()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $projeto_id  = Util::exigirId($_POST['projeto_id'] ?? null, 'Projeto inválido');
            $id_atendido = Util::exigirId($_POST['atendido_id'] ?? null, 'Atendido inválido');
            $id_status   = 1; // Status "Ativo" fixo ao vincular um atendido ao projeto

            Util::responderJson(['success' => $this->projetoDAO->adicionarAtendidoProjeto($projeto_id, $id_atendido, $id_status)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function removerAtendidoProjeto()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $id         = Util::exigirId($_POST['id'] ?? null, 'ID inválido');
            $projeto_id = Util::exigirId($_POST['projeto_id'] ?? null, 'ID de projeto inválido');

            Util::responderJson(['success' => $this->projetoDAO->removerAtendidoProjeto($id, $projeto_id)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function atualizarStatusAtendidoProjeto()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $id         = Util::exigirId($_POST['id'] ?? null, 'ID inválido');
            $projeto_id = Util::exigirId($_POST['projeto_id'] ?? null, 'Projeto inválido');
            $id_status  = Util::exigirId($_POST['id_status'] ?? null, 'Status inválido');

            Util::responderJson(['success' => $this->projetoDAO->atualizarStatusAtendidoProjeto($id, $projeto_id, $id_status)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    // ================== FUNÇÕES PARA TURMAS ==================

    public function listarExecutantesForaDaTurmaAjax()
    {
        try {
            $projeto_id = Util::exigirId($_GET['projeto_id'] ?? null, 'Parâmetros inválidos');
            $turma_id   = Util::exigirId($_GET['turma_id'] ?? null, 'Parâmetros inválidos');

            Util::responderJson(['success' => true, 'data' => $this->projetoDAO->listarExecutantesForaDaTurma($projeto_id, $turma_id)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function listarExecutantesDaTurmaAjax()
    {
        try {
            $turma_id = Util::exigirId($_GET['turma_id'] ?? null, 'Turma inválida');

            Util::responderJson(['success' => true, 'data' => $this->projetoDAO->listarExecutantesDaTurma($turma_id)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function listarAtendidosForaDaTurmaAjax()
    {
        try {
            $projeto_id = Util::exigirId($_GET['projeto_id'] ?? null, 'Parâmetros inválidos');
            $turma_id   = Util::exigirId($_GET['turma_id'] ?? null, 'Parâmetros inválidos');

            Util::responderJson(['success' => true, 'data' => $this->projetoDAO->listarAtendidosForaDaTurma($projeto_id, $turma_id)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function listarAtendidosDaTurmaAjax()
    {
        try {
            $turma_id = Util::exigirId($_GET['turma_id'] ?? null, 'Turma inválida');

            Util::responderJson(['success' => true, 'data' => $this->projetoDAO->listarAtendidosDaTurma($turma_id)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function listarTurmasAjax()
    {
        try {
            $projeto_id = Util::exigirId($_GET['projeto_id'] ?? null, 'Projeto inválido');

            Util::responderJson(['success' => true, 'data' => $this->projetoDAO->listarTurmasProjeto($projeto_id)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function listarUmaTurmaAjax()
    {
        try {
            $id_turma = Util::exigirId($_GET['id_turma'] ?? null, 'Turma inválida');
            $turma    = $this->projetoDAO->listarUmaTurma($id_turma);

            if (!$turma)
                throw new InvalidArgumentException('Turma não encontrada', 404);

            Util::responderJson(['success' => true, 'data' => $turma]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function editarTurma()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $id_turma   = Util::exigirId($_POST['id_turma'] ?? null, 'Turma inválida');
            $projeto_id = Util::exigirId($_POST['projeto_id'] ?? null, 'Projeto inválido');
            $nome       = Util::exigirTexto(filter_var($_POST['nome'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS), 'Nome da turma não informado');
            $descricao  = trim(filter_var($_POST['descricao'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS));
            $this->exigirTamanho($nome, 150, 'O nome da turma');
            $this->exigirTamanho($descricao, 255, 'A descrição da turma');

            Util::responderJson(['success' => $this->projetoDAO->editarTurma($id_turma, $projeto_id, $nome, $descricao !== '' ? $descricao : null)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function adicionarTurma()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $projeto_id = Util::exigirId($_POST['projeto_id'] ?? null, 'Projeto inválido');
            $nome       = Util::exigirTexto(filter_var($_POST['nome'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS), 'Nome da turma não informado');
            $descricao  = trim(filter_var($_POST['descricao'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS));
            $this->exigirTamanho($nome, 150, 'O nome da turma');
            $this->exigirTamanho($descricao, 255, 'A descrição da turma');

            $id_turma = $this->projetoDAO->adicionarTurma($projeto_id, $nome, $descricao !== '' ? $descricao : null);

            Util::responderJson(['success' => true, 'id_turma' => $id_turma]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function removerTurma()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $id_turma   = Util::exigirId($_POST['id_turma'] ?? null, 'Turma inválida');
            $projeto_id = Util::exigirId($_POST['projeto_id'] ?? null, 'ID de projeto inválido');

            Util::responderJson(['success' => $this->projetoDAO->removerTurma($id_turma, $projeto_id)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function adicionarExecutanteTurma()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $id_turma  = Util::exigirId($_POST['id_turma'] ?? null, 'Turma inválida');
            $id_pessoa = Util::exigirId($_POST['id_pessoa'] ?? null, 'Executante inválido');

            Util::responderJson(['success' => $this->projetoDAO->adicionarExecutanteTurma($id_turma, $id_pessoa)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function removerExecutanteTurma()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $id_turma  = Util::exigirId($_POST['id_turma'] ?? null, 'Turma inválida');
            $id_pessoa = Util::exigirId($_POST['id_pessoa'] ?? null, 'ID de pessoa inválido');

            Util::responderJson(['success' => $this->projetoDAO->removerExecutanteTurma($id_turma, $id_pessoa)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function adicionarAtendidoTurma()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $id_turma    = Util::exigirId($_POST['id_turma'] ?? null, 'Turma inválida');
            $id_atendido = Util::exigirId($_POST['id_atendido'] ?? null, 'Atendido inválido');

            Util::responderJson(['success' => $this->projetoDAO->adicionarAtendidoTurma($id_turma, $id_atendido)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }

    public function removerAtendidoTurma()
    {
        try {
            Csrf::exigirToken($_POST['csrf_token'] ?? null);
            $id_turma    = Util::exigirId($_POST['id_turma'] ?? null, 'Turma inválida');
            $id_atendido = Util::exigirId($_POST['id_atendido'] ?? null, 'ID de atendido inválido');

            Util::responderJson(['success' => $this->projetoDAO->removerAtendidoTurma($id_turma, $id_atendido)]);
        } catch (Exception $e) {
            Util::tratarException($e, self::ERRO_INTERNO);
        }
    }
}
