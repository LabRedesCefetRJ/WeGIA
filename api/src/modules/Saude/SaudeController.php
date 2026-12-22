<?php

namespace api\modules\Saude;

use api\modules\Auth\UserRepository;
use Psr\Http\Message\UploadedFileInterface;
use Slim\Psr7\Request;
use Slim\Psr7\Response;

class SaudeController
{
    private SaudeService $saudeService;
    private UserRepository $userRepository;

    public function __construct(SaudeService $saudeService, UserRepository $userRepository)
    {
        $this->saudeService = $saudeService;
        $this->userRepository = $userRepository;
    }

    public function getEspecialidades(Request $request, Response $response, array $args = []): Response
    {
        try {
            $especialidades = $this->saudeService->listarEspecialidades();

            $response->getBody()->write(json_encode($especialidades, JSON_UNESCAPED_UNICODE));

            return $response
                ->withStatus(200)
                ->withHeader('Content-Type', 'application/json');
        } catch (\Throwable $e) {
            $statusCode = (int) $e->getCode();
            if ($statusCode < 400 || $statusCode > 599) {
                $statusCode = 500;
            }

            $response->getBody()->write(json_encode([
                'error' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE));

            return $response
                ->withStatus($statusCode)
                ->withHeader('Content-Type', 'application/json');
        }
    }

    public function getModelosParecer(Request $request, Response $response, array $args = []): Response
    {
        try {
            $modelos = $this->saudeService->listarModelosParecer();

            $response->getBody()->write(json_encode($modelos, JSON_UNESCAPED_UNICODE));

            return $response
                ->withStatus(200)
                ->withHeader('Content-Type', 'application/json');
        } catch (\Throwable $e) {
            $statusCode = (int) $e->getCode();
            if ($statusCode < 400 || $statusCode > 599) {
                $statusCode = 500;
            }

            $response->getBody()->write(json_encode([
                'error' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE));

            return $response
                ->withStatus($statusCode)
                ->withHeader('Content-Type', 'application/json');
        }
    }

    public function listarModelosAvaliacao(Request $request, Response $response): Response
    {
        try {
            $modelos = $this->saudeService->listarModelosAvaliacao();
            $response->getBody()->write(json_encode($modelos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

            return $response
                ->withStatus(200)
                ->withHeader('Content-Type', 'application/json');
        } catch (\Throwable $e) {
            return $this->erro($response, $e);
        }
    }

    public function obterModeloAvaliacao(Request $request, Response $response, array $args): Response
    {
        try {
            $id = $this->validarIdAvaliacao($args['id'] ?? null);
            $modelo = $this->saudeService->obterModeloAvaliacao($id);
            $response->getBody()->write(json_encode($modelo, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

            return $response
                ->withStatus(200)
                ->withHeader('Content-Type', 'application/json');
        } catch (\Throwable $e) {
            return $this->erro($response, $e);
        }
    }

    public function criarModeloAvaliacao(Request $request, Response $response): Response
    {
        try {
            $dados = $this->validarBodyAvaliacao($request);
            $idFuncionario = $this->obterIdFuncionarioAutenticado($request);
            $modelo = $this->saudeService->criarModeloAvaliacao($idFuncionario, $dados);
            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $modelo,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

            return $response
                ->withStatus(201)
                ->withHeader('Content-Type', 'application/json');
        } catch (\Throwable $e) {
            return $this->erro($response, $e);
        }
    }

    public function atualizarModeloAvaliacao(Request $request, Response $response, array $args): Response
    {
        try {
            $id = $this->validarIdAvaliacao($args['id'] ?? null);
            $dados = $this->validarBodyAvaliacao($request);
            $modelo = $this->saudeService->atualizarModeloAvaliacao($id, $dados);
            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $modelo,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

            return $response
                ->withStatus(200)
                ->withHeader('Content-Type', 'application/json');
        } catch (\Throwable $e) {
            return $this->erro($response, $e);
        }
    }

    public function atualizarStatusModeloAvaliacao(Request $request, Response $response, array $args): Response
    {
        try {
            $id = $this->validarIdAvaliacao($args['id'] ?? null);
            $dados = $this->validarBodyAvaliacao($request);
            if (
                count($dados) !== 1
                || !array_key_exists('active', $dados)
                || !is_bool($dados['active'])
            ) {
                throw new \InvalidArgumentException('O corpo deve conter somente active como booleano.', 400);
            }

            $this->saudeService->atualizarStatusModeloAvaliacao($id, $dados['active']);
            $response->getBody()->write(json_encode([
                'success' => true,
                'id' => $id,
                'active' => $dados['active'],
                'message' => 'Status do modelo de avaliação atualizado com sucesso.',
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

            return $response
                ->withStatus(200)
                ->withHeader('Content-Type', 'application/json');
        } catch (\Throwable $e) {
            return $this->erro($response, $e);
        }
    }

    public function excluirModeloAvaliacao(Request $request, Response $response, array $args): Response
    {
        try {
            $id = $this->validarIdAvaliacao($args['id'] ?? null);
            $this->saudeService->excluirModeloAvaliacao($id);
            $response->getBody()->write(json_encode([
                'success' => true,
                'message' => 'Modelo de avaliação excluído com sucesso.',
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

            return $response
                ->withStatus(200)
                ->withHeader('Content-Type', 'application/json');
        } catch (\Throwable $e) {
            return $this->erro($response, $e);
        }
    }

    private function validarIdAvaliacao(mixed $id): int
    {
        $idValidado = filter_var($id, FILTER_VALIDATE_INT);
        if ($idValidado === false || $idValidado === null || $idValidado < 1) {
            throw new \InvalidArgumentException('ID do modelo de avaliação inválido.', 400);
        }

        return $idValidado;
    }

    private function validarBodyAvaliacao(Request $request): array
    {
        $dados = $request->getParsedBody();
        if (!is_array($dados)) {
            throw new \InvalidArgumentException('O corpo da requisição deve ser um objeto JSON.', 400);
        }

        return $dados;
    }

    private function obterIdFuncionarioAutenticado(Request $request): int
    {
        $idPessoa = filter_var($request->getAttribute('user_id'), FILTER_VALIDATE_INT);
        if ($idPessoa === false || $idPessoa === null || $idPessoa < 1) {
            throw new \RuntimeException('Usuário autenticado inválido.', 401);
        }

        $idFuncionario = $this->userRepository->findFuncionarioIdByPessoaId($idPessoa);
        if ($idFuncionario === null) {
            throw new \RuntimeException('Usuário autenticado não possui funcionário associado.', 403);
        }

        return $idFuncionario;
    }

    public function getArquivoModeloParecer(Request $request, Response $response, array $args = []): Response
    {
        try {
            $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id === null || $id < 1) {
                throw new \InvalidArgumentException('ID do modelo de parecer inválido.', 400);
            }

            $arquivo = $this->saudeService->obterArquivoModeloParecer($id);
            $nomeArquivo = sprintf('modelo-%d.%s', $id, $arquivo['extensao']);

            $response->getBody()->write($arquivo['conteudo']);

            return $response
                ->withStatus(200)
                ->withHeader('Content-Type', $arquivo['mime_type'])
                ->withHeader('Content-Length', (string) strlen($arquivo['conteudo']))
                ->withHeader('Content-Disposition', 'attachment; filename="' . $nomeArquivo . '"');
        } catch (\Throwable $e) {
            $statusCode = (int) $e->getCode();
            if ($statusCode < 400 || $statusCode > 599) {
                $statusCode = 500;
            }

            $response->getBody()->write(json_encode([
                'error' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE));

            return $response
                ->withStatus($statusCode)
                ->withHeader('Content-Type', 'application/json');
        }
    }

    public function salvarModeloParecer(Request $request, Response $response): Response
    {
        try {
            $body = $request->getParsedBody() ?? [];
            $descricao = trim((string) ($body['descricao'] ?? ''));
            $uploadedFiles = $request->getUploadedFiles();
            $arquivo = $uploadedFiles['arquivo'] ?? null;

            if ($descricao === '') {
                throw new \InvalidArgumentException('Descrição do modelo de parecer é obrigatória', 400);
            }

            if (!$arquivo instanceof UploadedFileInterface) {
                throw new \InvalidArgumentException('Arquivo do modelo de parecer é obrigatório', 400);
            }

            $modeloId = $this->saudeService->salvarModeloParecer($descricao, $arquivo);

            $response->getBody()->write(json_encode([
                'success' => true,
                'message' => 'Modelo de parecer salvo com sucesso',
                'modelo' => [
                    'id' => $modeloId,
                ],
            ], JSON_UNESCAPED_UNICODE));

            return $response
                ->withStatus(201)
                ->withHeader('Content-Type', 'application/json');
        } catch (\Throwable $e) {
            $statusCode = (int) $e->getCode();
            if ($statusCode < 400 || $statusCode > 599) {
                $statusCode = 500;
            }

            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE));

            return $response
                ->withStatus($statusCode)
                ->withHeader('Content-Type', 'application/json');
        }
    }

    public function getEspecialidadesDoUsuario(Request $request, Response $response): Response
    {
        return $this->jsonResult($response, fn () => $this->saudeService->listarEspecialidadesDoUsuario((int) $request->getAttribute('user_id')));
    }

    public function getPareceresAtendido(Request $request, Response $response, array $args = []): Response
    {
        return $this->jsonResult($response, fn () => $this->saudeService->listarPareceresAtendido((int) ($args['idAtendido'] ?? 0)));
    }

    public function getArquivoParecer(Request $request, Response $response, array $args = []): Response
    {
        try {
            $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id === null || $id < 1) {
                throw new \InvalidArgumentException('ID do parecer inválido.', 400);
            }
            $arquivo = $this->saudeService->obterArquivoParecer($id);
            $response->getBody()->write($arquivo['documento']);
            return $response->withStatus(200)
                ->withHeader('Content-Type', 'application/pdf')
                ->withHeader('Content-Length', (string) strlen($arquivo['documento']))
                ->withHeader('Content-Disposition', 'attachment; filename="parecer-' . $id . '.pdf"');
        } catch (\Throwable $e) {
            return $this->erro($response, $e);
        }
    }

    public function salvarParecer(Request $request, Response $response): Response
    {
        try {
            $body = $request->getParsedBody() ?? [];
            if (is_string($body)) {
                $body = json_decode($body, true) ?? [];
            }
            $idModelo = isset($body['id_modelo_documento']) && $body['id_modelo_documento'] !== ''
                ? filter_var($body['id_modelo_documento'], FILTER_VALIDATE_INT)
                : null;
            if ($idModelo === false) {
                throw new \InvalidArgumentException('ID do modelo inválido.', 400);
            }
            $id = $this->saudeService->salvarParecer(
                (int) $request->getAttribute('user_id'),
                (int) ($body['id_atendido'] ?? 0),
                (int) ($body['id_saude_especialidade'] ?? 0),
                $idModelo,
                (string) ($body['documento_html'] ?? '')
            );
            $response->getBody()->write(json_encode(['success' => true, 'id' => $id, 'message' => 'Parecer salvo com sucesso.'], JSON_UNESCAPED_UNICODE));
            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
        } catch (\Throwable $e) {
            return $this->erro($response, $e);
        }
    }

    private function jsonResult(Response $response, callable $operation): Response
    {
        try {
            $response->getBody()->write(json_encode($operation(), JSON_UNESCAPED_UNICODE));
            return $response->withStatus(200)->withHeader('Content-Type', 'application/json');
        } catch (\Throwable $e) {
            return $this->erro($response, $e);
        }
    }

    private function erro(Response $response, \Throwable $e): Response
    {
        $status = (int) $e->getCode();
        if ($status < 400 || $status > 599) {
            $status = 500;
        }
        $response->getBody()->write(json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE));
        return $response->withStatus($status)->withHeader('Content-Type', 'application/json');
    }
}
