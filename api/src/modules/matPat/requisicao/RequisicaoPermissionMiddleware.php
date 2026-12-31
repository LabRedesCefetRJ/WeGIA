<?php

namespace api\modules\matPat\requisicao;

use api\modules\Auth\UserRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response as SlimResponse;

class RequisicaoPermissionMiddleware
{
    public const LEITURA = 5;
    public const ESCRITA = 3;

    public function __construct(private UserRepository $access, private int $acao)
    {
    }

    public function __invoke(Request $request, RequestHandlerInterface $handler): Response
    {
        $nivel = $this->access->getAccessLevel((int) $request->getAttribute('user_id'), Requisicao::ID_RECURSO);

        if ($nivel !== null && ($nivel & $this->acao) === $this->acao) {
            return $handler->handle($request);
        }

        $response = new SlimResponse(403);
        $response->getBody()->write(json_encode(
            ['error' => 'Usuário sem permissão para acessar este recurso.'],
            JSON_UNESCAPED_UNICODE
        ));

        return $response->withHeader('Content-Type', 'application/json');
    }
}
