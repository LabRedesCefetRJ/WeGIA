<?php

namespace api\modules\matPat\requisicao;

use api\contracts\services\RequisicaoServiceInterface;
use DomainException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Throwable;

class RequisicaoController
{
    public function __construct(private RequisicaoServiceInterface $service)
    {
    }

    public function listar(Request $request, Response $response): Response
    {
        return $this->json($response, ['data' => $this->service->listarDoAlmoxarife((int) $request->getAttribute('user_id'))]);
    }

    public function listarMinhas(Request $request, Response $response): Response
    {
        return $this->json($response, ['data' => $this->service->listarDoSolicitante((int) $request->getAttribute('user_id'))]);
    }

    public function detalharMinha(Request $request, Response $response, array $args): Response
    {
        $idRequisicao = filter_var($args['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($idRequisicao === false) {
            return $this->responderRequisicao($response, null);
        }

        return $this->responderRequisicao($response, $this->service->detalharDoSolicitante(
            $idRequisicao,
            (int) $request->getAttribute('user_id')
        ));
    }

    public function editarMinha(Request $request, Response $response, array $args): Response
    {
        $idRequisicao = filter_var($args['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($idRequisicao === false) {
            return $this->responderRequisicao($response, null);
        }

        $dados = $request->getParsedBody();
        if (!is_array($dados)) {
            return $this->json($response, ['error' => 'Corpo da requisição inválido.'], 400);
        }

        try {
            $id = $this->service->editar($idRequisicao, (int) $request->getAttribute('user_id'), $dados);

            return $this->responderRequisicao($response, $id === null ? null : ['id_requisicao' => $id]);
        } catch (InvalidArgumentException $e) {
            return $this->json($response, ['error' => $e->getMessage()], 400);
        } catch (DomainException $e) {
            return $this->json($response, ['error' => $e->getMessage()], 409);
        }
    }

    public function excluirMinha(Request $request, Response $response, array $args): Response
    {
        $idRequisicao = filter_var($args['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($idRequisicao === false) {
            return $this->responderRequisicao($response, null);
        }

        try {
            $excluida = $this->service->excluir($idRequisicao, (int) $request->getAttribute('user_id'));

            return $excluida ? $response->withStatus(204) : $this->responderRequisicao($response, null);
        } catch (DomainException $e) {
            return $this->json($response, ['error' => $e->getMessage()], 409);
        }
    }

    public function detalhar(Request $request, Response $response, array $args): Response
    {
        $idRequisicao = filter_var($args['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($idRequisicao === false) {
            return $this->responderRequisicao($response, null);
        }

        $dados = $this->service->detalharAtendimento($idRequisicao, (int) $request->getAttribute('user_id'));

        return $this->responderRequisicao($response, $dados);
    }

    public function atender(Request $request, Response $response, array $args): Response
    {
        $idRequisicao = filter_var($args['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($idRequisicao === false) {
            return $this->responderRequisicao($response, null);
        }

        $dados = $request->getParsedBody();
        if (!is_array($dados)) {
            return $this->json($response, ['error' => 'Corpo da requisição inválido.'], 400);
        }

        try {
            $resultado = $this->service->atender($idRequisicao, (int) $request->getAttribute('user_id'), $dados);

            return $this->responderRequisicao($response, $resultado);
        } catch (InvalidArgumentException $e) {
            return $this->json($response, ['error' => $e->getMessage()], 400);
        } catch (DomainException $e) {
            return $this->json($response, ['error' => $e->getMessage()], 409);
        }
    }

    private function responderRequisicao(Response $response, ?array $dados): Response
    {
        return $dados === null
            ? $this->json($response, ['error' => 'Requisição não encontrada.'], 404)
            : $this->json($response, ['data' => $dados]);
    }

    public function listarOpcoes(Request $request, Response $response): Response
    {
        $parametros = $request->getQueryParams();
        if (isset($parametros['id_almoxarifado_destino'])) {
            $idDestino = filter_var($parametros['id_almoxarifado_destino'], FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 2147483647],
            ]);
            if ($idDestino === false) {
                return $this->json($response, ['error' => 'Almoxarifado de destino inválido.'], 400);
            }

            return $this->json($response, ['data' => [
                'estoque_destino' => (object) $this->service->listarEstoqueDestino($idDestino),
            ]]);
        }

        $parametro = $parametros['id_almoxarifado'] ?? null;
        $idAlmoxarifado = $parametro === null ? null : filter_var($parametro, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647],
        ]);

        if ($idAlmoxarifado === false) {
            return $this->json($response, ['error' => 'Almoxarifado inválido.'], 400);
        }

        return $this->json($response, ['data' => $this->service->listarOpcoes($idAlmoxarifado)]);
    }

    public function incluir(Request $request, Response $response): Response
    {
        $dados = $request->getParsedBody();
        if (!is_array($dados)) {
            return $this->json($response, ['error' => 'Corpo da requisição inválido.'], 400);
        }

        try {
            $this->service->incluir((int) $request->getAttribute('user_id'), $dados);

            return $this->json($response, [
                'message' => 'Requisição cadastrada com sucesso.',
            ], 201);
        } catch (InvalidArgumentException $e) {
            return $this->json($response, ['error' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return $this->json($response, ['error' => 'Erro ao cadastrar requisição.'], 500);
        }
    }

    private function json(Response $response, array $dados, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($dados, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }
}
