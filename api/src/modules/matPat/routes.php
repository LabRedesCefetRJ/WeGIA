<?php

use api\Container\AppContainer;
use api\modules\Auth\AuthMiddleware;
use api\contracts\services\RequisicaoServiceInterface;
use api\modules\Auth\UserRepository;
use api\modules\matPat\requisicao\ItemRequisicaoRepository;
use api\modules\matPat\requisicao\RequisicaoController;
use api\modules\matPat\requisicao\RequisicaoPermissionMiddleware;
use api\modules\matPat\requisicao\RequisicaoRepository;
use api\modules\matPat\requisicao\RequisicaoService;
use Slim\App;

return [
    'dependencies' => [
        RequisicaoRepository::class => function ($container) {
            return new RequisicaoRepository($container->get(PDO::class));
        },
        ItemRequisicaoRepository::class => function ($container) {
            return new ItemRequisicaoRepository($container->get(PDO::class));
        },
        RequisicaoServiceInterface::class => function ($container) {
            return new RequisicaoService(
                $container->get(PDO::class),
                $container->get(RequisicaoRepository::class),
                $container->get(ItemRequisicaoRepository::class)
            );
        },
        RequisicaoController::class => function ($container) {
            return new RequisicaoController($container->get(RequisicaoServiceInterface::class));
        },
    ],
    'routes' => function (App $app, AppContainer $container): void {
        $usuariosRequisicao = $container->get(UserRepository::class);

        $app->get('/matpat/requisicoes', [RequisicaoController::class, 'listar'])
            ->add(new RequisicaoPermissionMiddleware($usuariosRequisicao, RequisicaoPermissionMiddleware::LEITURA))
            ->add($container->get(AuthMiddleware::class));

        $app->get('/matpat/requisicoes/opcoes', [RequisicaoController::class, 'listarOpcoes'])
            ->add(new RequisicaoPermissionMiddleware($usuariosRequisicao, RequisicaoPermissionMiddleware::ESCRITA))
            ->add($container->get(AuthMiddleware::class));

        $app->get('/matpat/requisicoes/minhas', [RequisicaoController::class, 'listarMinhas'])
            ->add(new RequisicaoPermissionMiddleware($usuariosRequisicao, RequisicaoPermissionMiddleware::LEITURA))
            ->add($container->get(AuthMiddleware::class));

        $app->get('/matpat/requisicoes/minhas/{id:[1-9][0-9]{0,9}}', [RequisicaoController::class, 'detalharMinha'])
            ->add(new RequisicaoPermissionMiddleware($usuariosRequisicao, RequisicaoPermissionMiddleware::LEITURA))
            ->add($container->get(AuthMiddleware::class));

        $app->put('/matpat/requisicoes/minhas/{id:[1-9][0-9]{0,9}}', [RequisicaoController::class, 'editarMinha'])
            ->add(new RequisicaoPermissionMiddleware($usuariosRequisicao, RequisicaoPermissionMiddleware::ESCRITA))
            ->add($container->get(AuthMiddleware::class));

        $app->delete('/matpat/requisicoes/minhas/{id:[1-9][0-9]{0,9}}', [RequisicaoController::class, 'excluirMinha'])
            ->add(new RequisicaoPermissionMiddleware($usuariosRequisicao, RequisicaoPermissionMiddleware::ESCRITA))
            ->add($container->get(AuthMiddleware::class));

        $app->get('/matpat/requisicoes/{id:[1-9][0-9]{0,9}}', [RequisicaoController::class, 'detalhar'])
            ->add(new RequisicaoPermissionMiddleware($usuariosRequisicao, RequisicaoPermissionMiddleware::LEITURA))
            ->add($container->get(AuthMiddleware::class));

        $app->post('/matpat/requisicoes/{id:[1-9][0-9]{0,9}}/atendimento', [RequisicaoController::class, 'atender'])
            ->add(new RequisicaoPermissionMiddleware($usuariosRequisicao, RequisicaoPermissionMiddleware::ESCRITA))
            ->add($container->get(AuthMiddleware::class));

        $app->post('/matpat/requisicoes', [RequisicaoController::class, 'incluir'])
            ->add(new RequisicaoPermissionMiddleware($usuariosRequisicao, RequisicaoPermissionMiddleware::ESCRITA))
            ->add($container->get(AuthMiddleware::class));
    },
];
