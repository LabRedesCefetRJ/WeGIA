<?php

namespace api\modules\Saude\evolucao;

use Slim\Psr7\Request;
use Slim\Psr7\Response;

class SaudeEvolucaoController
{
    private SaudeEvolucaoService $saudeEvolucaoService;

    public function __construct(SaudeEvolucaoService $saudeEvolucaoService)
    {
        $this->saudeEvolucaoService = $saudeEvolucaoService;
    }

    public function getEvolucoesPaciente(Request $request, Response $response, array $args = []): Response
    {
        return $this->jsonResult($response, fn() => $this->saudeEvolucaoService->listarEvolucoesPaciente(
            $this->validarId($args['idFichamedica'] ?? $args['idFichaMedica'] ?? null, 'ID da ficha médica inválido.')
        ));
    }

    public function getEspecialidadesDoEspecialista(Request $request, Response $response): Response
    {
        return $this->jsonResult($response, fn() => $this->saudeEvolucaoService->listarEspecialidadesDoEspecialista(
            $this->validarId($request->getAttribute('user_id'), 'Usuário autenticado inválido.')
        ));
    }

    /** Mantém compatibilidade com consumidores que ainda usam o nome antigo da ação. */
    public function getEvolucoesAtendido(Request $request, Response $response, array $args = []): Response
    {
        return $this->getEvolucoesPaciente($request, $response, $args);
    }

    public function getEvolucoesAtivasPaciente(Request $request, Response $response, array $args = []): Response
    {
        return $this->jsonResult($response, fn() => $this->saudeEvolucaoService->listarEvolucoesAtivasPaciente(
            $this->validarId($args['idFichamedica'] ?? $args['idFichaMedica'] ?? null, 'ID da ficha médica inválido.')
        ));
    }

    public function getEvolucoesAnuladasPaciente(Request $request, Response $response, array $args = []): Response
    {
        return $this->jsonResult($response, fn() => $this->saudeEvolucaoService->listarEvolucoesAnuladasPaciente(
            $this->validarId($args['idFichamedica'] ?? $args['idFichaMedica'] ?? null, 'ID da ficha médica inválido.')
        ));
    }

    public function getEvolucoesPorEspecialidade(Request $request, Response $response, array $args = []): Response
    {
        return $this->jsonResult($response, fn() => $this->saudeEvolucaoService->listarEvolucaoPorEspecialidade(
            $this->validarId($args['idFichaMedica'] ?? null, 'ID da ficha médica inválido.'),
            $this->validarId($args['idEspecialidade'] ?? null, 'ID da especialidade inválido.')
        ));
    }

    public function getEvolucao(Request $request, Response $response, array $args = []): Response
    {
        return $this->jsonResult($response, fn() => $this->saudeEvolucaoService->listarEvolucao(
            $this->validarId($args['id'] ?? null, 'ID da evolução inválido.')
        ));
    }

    public function salvarEvolucao(Request $request, Response $response): Response
    {
        try {
            $body = $this->body($request);
            $descricao = trim((string) ($body['descricao'] ?? ''));
            if ($descricao === '') {
                throw new \InvalidArgumentException('Descrição da evolução é obrigatória.', 400);
            }
            $dataRegistro = trim((string) ($body['data_registro'] ?? ''));
            if ($dataRegistro === '') {
                throw new \InvalidArgumentException('Data de registro é obrigatória.', 400);
            }

            $idPessoa = $this->validarId($request->getAttribute('user_id'), 'Usuário autenticado inválido.');
            $id = $this->saudeEvolucaoService->cadastrarEvolucaoDoUsuario(
                $this->validarId($body['id_fichamedica'] ?? null, 'ID da ficha médica inválido.'),
                $idPessoa,
                $this->validarId($body['id_especialidade'] ?? null, 'ID da especialidade inválido.'),
                $descricao,
                $dataRegistro
            );
            return $this->json($response, ['success' => true, 'id' => $id, 'message' => 'Evolução cadastrada com sucesso.'], 201);
        } catch (\Throwable $e) {
            return $this->erro($response, $e);
        }
    }

    public function atualizarEvolucao(Request $request, Response $response, array $args = []): Response
    {
        try {
            $id = $this->validarId($args['id'] ?? null, 'ID da evolução inválido.');
            $body = $this->body($request);
            $descricao = trim((string) ($body['descricao'] ?? ''));
            if ($descricao === '') {
                throw new \InvalidArgumentException('Descrição da evolução é obrigatória.', 400);
            }
            $idPessoa = $this->validarId($request->getAttribute('user_id'), 'Usuário autenticado inválido.');
            $this->saudeEvolucaoService->editarDescricao($id, $descricao, $idPessoa);
            return $this->json($response, ['success' => true, 'message' => 'Descrição da evolução atualizada com sucesso.']);
        } catch (\Throwable $e) {
            return $this->erro($response, $e);
        }
    }

    public function anularEvolucao(Request $request, Response $response, array $args = []): Response
    {
        try {
            $id = $this->validarId($args['id'] ?? null, 'ID da evolução inválido.');
            $body = $this->body($request);
            $motivo = trim((string) ($body['motivo_anulacao'] ?? ''));
            if ($motivo === '') {
                throw new \InvalidArgumentException('Motivo da anulação é obrigatório.', 400);
            }
            $idFuncionario = $this->validarId($request->getAttribute('user_id'), 'Funcionário responsável pela anulação inválido.');
            $this->saudeEvolucaoService->desativarEvolucao($id, $motivo, $idFuncionario);
            return $this->json($response, ['success' => true, 'message' => 'Evolução anulada com sucesso.']);
        } catch (\Throwable $e) {
            return $this->erro($response, $e);
        }
    }

    private function body(Request $request): array
    {
        $body = $request->getParsedBody() ?? [];
        if (is_string($body)) {
            $body = json_decode($body, true) ?? [];
        }
        return is_array($body) ? $body : [];
    }

    private function validarId(mixed $valor, string $mensagem): int
    {
        $id = filter_var($valor, FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id < 1) {
            throw new \InvalidArgumentException($mensagem, 400);
        }
        return $id;
    }

    private function jsonResult(Response $response, callable $operation): Response
    {
        try {
            $resultado = $operation();
            // Entidades de domínio são serializadas mantendo o contrato do JSON.
            if ($resultado instanceof SaudeEvolucao) {
                $resultado = $resultado->toArray();
            } elseif (is_array($resultado)) {
                $resultado = array_map(
                    static fn($item) => $item instanceof SaudeEvolucao ? $item->toArray() : $item,
                    $resultado
                );
            }
            return $this->json($response, $resultado);
        } catch (\Throwable $e) {
            return $this->erro($response, $e);
        }
    }

    private function json(Response $response, array $data, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $response->withStatus($status)->withHeader('Content-Type', 'application/json');
    }

    private function erro(Response $response, \Throwable $e): Response
    {
        $status = (int) $e->getCode();
        if ($status < 400 || $status > 599) {
            $status = 500;
        }
        return $this->json($response, ['success' => false, 'error' => $e->getMessage()], $status);
    }
}
