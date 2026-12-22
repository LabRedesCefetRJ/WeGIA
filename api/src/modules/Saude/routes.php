<?php

use api\contracts\services\SaudeServiceInterface;
use api\Container\AppContainer;
use api\modules\Auth\AuthMiddleware;
use api\modules\Auth\UserRepository;
use api\modules\Saude\SaudeController;
use api\modules\Saude\SaudeMiddleware;
use api\modules\Saude\SaudeRepository;
use api\modules\Saude\SaudeService;
use api\modules\Saude\SaudeParecerPdfConverter;
use api\modules\Saude\evolucao\SaudeEvolucaoController;
use api\modules\Saude\evolucao\SaudeEvolucaoRepository;
use api\modules\Saude\evolucao\SaudeEvolucaoService;
use Slim\App;

return [
    'dependencies' => [
        SaudeRepository::class => function ($container) {
            return new SaudeRepository($container->get(PDO::class));
        },
        SaudeService::class => function ($container) {
            return new SaudeService($container->get(SaudeRepository::class), $container->get(SaudeParecerPdfConverter::class));
        },
        SaudeParecerPdfConverter::class => function () {
            return new SaudeParecerPdfConverter();
        },
        SaudeServiceInterface::class => function ($container) {
            return $container->get(SaudeService::class);
        },
        SaudeController::class => function ($container) {
            return new SaudeController(
                $container->get(SaudeService::class),
                $container->get(UserRepository::class)
            );
        },
        SaudeMiddleware::class => function ($container) {
            return new SaudeMiddleware($container->get(UserRepository::class), 5);
        },
        SaudeEvolucaoRepository::class => function ($container) {
            return new SaudeEvolucaoRepository($container->get(PDO::class));
        },
        SaudeEvolucaoService::class => function ($container) {
            return new SaudeEvolucaoService($container->get(SaudeEvolucaoRepository::class));
        },
        SaudeEvolucaoController::class => function ($container) {
            return new SaudeEvolucaoController($container->get(SaudeEvolucaoService::class));
        },
    ],
    'routes' => function (App $app, AppContainer $container): void {
        $authMiddleware = $container->get(AuthMiddleware::class);
        $saudeMiddleware = $container->get(SaudeMiddleware::class);

        $protegida = static function ($route) use ($authMiddleware, $saudeMiddleware) {
            return $route->add($saudeMiddleware)->add($authMiddleware);
        };

        $app->get('/saude/especialidades', [SaudeController::class, 'getEspecialidades'])
            ->add($saudeMiddleware)
            ->add($authMiddleware);
        $app->get('/saude/parecer/modelo', [SaudeController::class, 'getModelosParecer'])
            ->add($authMiddleware);
        $app->get('/saude/parecer/especialidades', [SaudeController::class, 'getEspecialidadesDoUsuario'])
            ->add($saudeMiddleware)
            ->add($authMiddleware);
        $app->get('/saude/parecer/atendido/{idAtendido}', [SaudeController::class, 'getPareceresAtendido'])
            ->add($saudeMiddleware)
            ->add($authMiddleware);
        $app->get('/saude/parecer/{id}/file', [SaudeController::class, 'getArquivoParecer'])
            ->add($saudeMiddleware)
            ->add($authMiddleware);
        $app->post('/saude/parecer', [SaudeController::class, 'salvarParecer'])
            ->add($saudeMiddleware)
            ->add($authMiddleware);
        $app->get('/saude/parecer/modelo/{id}/file', [SaudeController::class, 'getArquivoModeloParecer'])
            ->add($saudeMiddleware)
            ->add($authMiddleware);
        $app->post('/saude/parecer/modelo', [SaudeController::class, 'salvarModeloParecer'])
            ->add($authMiddleware);

        $protegida($app->get('/saude/evolucoes/especialidades', [SaudeEvolucaoController::class, 'getEspecialidadesDoEspecialista']));
        $protegida($app->get('/saude/evolucoes/ficha/{idFichaMedica}/especialidade/{idEspecialidade}', [SaudeEvolucaoController::class, 'getEvolucoesPorEspecialidade']));
        $protegida($app->get('/saude/evolucoes/ficha/{idFichamedica}', [SaudeEvolucaoController::class, 'getEvolucoesPaciente']));
        $protegida($app->get('/saude/evolucoes/{id}', [SaudeEvolucaoController::class, 'getEvolucao']));
        $protegida($app->post('/saude/evolucoes', [SaudeEvolucaoController::class, 'salvarEvolucao']));
        $protegida($app->post('/saude/evolucoes/{id}/edicao', [SaudeEvolucaoController::class, 'atualizarEvolucao']));
        // Mantém PUT para ambientes onde o método PUT é permitido pelo servidor web.
        $protegida($app->put('/saude/evolucoes/{id}', [SaudeEvolucaoController::class, 'atualizarEvolucao']));
        $protegida($app->post('/saude/evolucoes/{id}/anulacao', [SaudeEvolucaoController::class, 'anularEvolucao']));

        $protegida($app->get('/saude/avaliacoes/modelo', [SaudeController::class, 'listarModelosAvaliacao']));
        $protegida($app->get('/saude/avaliacoes/modelo/{id}', [SaudeController::class, 'obterModeloAvaliacao']));
        $protegida($app->post('/saude/avaliacoes/modelo', [SaudeController::class, 'criarModeloAvaliacao']));
        $protegida($app->put('/saude/avaliacoes/modelo/{id}', [SaudeController::class, 'atualizarModeloAvaliacao']));
        $protegida($app->patch('/saude/avaliacoes/modelo/{id}', [SaudeController::class, 'atualizarStatusModeloAvaliacao']));
        $protegida($app->delete('/saude/avaliacoes/modelo/{id}', [SaudeController::class, 'excluirModeloAvaliacao']));
    },
];
