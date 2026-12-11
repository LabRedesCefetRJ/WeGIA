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
            return new SaudeController($container->get(SaudeService::class));
        },
        SaudeMiddleware::class => function ($container) {
            return new SaudeMiddleware($container->get(UserRepository::class), 5);
        },
    ],
    'routes' => function (App $app, AppContainer $container): void {
        $authMiddleware = $container->get(AuthMiddleware::class);
        $saudeMiddleware = $container->get(SaudeMiddleware::class);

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
    },
];
