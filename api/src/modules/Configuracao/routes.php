<?php

use api\Container\AppContainer;
use api\modules\Auth\AuthMiddleware;
use api\modules\Auth\UserRepository;
use api\modules\Configuracao\DocumentoCorpoHtmlConverter;
use api\modules\Configuracao\DocumentoModeloController;
use api\modules\Configuracao\DocumentoModeloRepository;
use api\modules\Configuracao\DocumentoModeloService;
use Slim\App;

return [
    'dependencies' => [
        DocumentoModeloRepository::class => function ($container) {
            return new DocumentoModeloRepository($container->get(PDO::class));
        },
        DocumentoCorpoHtmlConverter::class => function () {
            return new DocumentoCorpoHtmlConverter();
        },
        DocumentoModeloService::class => function ($container) {
            return new DocumentoModeloService(
                $container->get(DocumentoModeloRepository::class),
                $container->get(UserRepository::class),
                $container->get(DocumentoCorpoHtmlConverter::class)
            );
        },
        DocumentoModeloController::class => function ($container) {
            return new DocumentoModeloController($container->get(DocumentoModeloService::class));
        },
    ],
    'routes' => function (App $app, AppContainer $container): void {
        $authMiddleware = $container->get(AuthMiddleware::class);

        $app->get('/configuracao/documentos/modelo/importaveis', [DocumentoModeloController::class, 'getModelosImportaveis'])
            ->add($authMiddleware);
        $app->get('/configuracao/documentos/modelo/{id}/body', [DocumentoModeloController::class, 'getCorpoModeloImportavel'])
            ->add($authMiddleware);
        $app->get('/configuracao/documentos/modelo/{id}/file', [DocumentoModeloController::class, 'getArquivoModelo'])
            ->add($authMiddleware);
        $app->get('/configuracao/documentos/modelo', [DocumentoModeloController::class, 'getModelos'])
            ->add($authMiddleware);
        $app->post('/configuracao/documentos/modelo', [DocumentoModeloController::class, 'salvarModelo'])
            ->add($authMiddleware);
        $app->put('/configuracao/documentos/modelo/{id}', [DocumentoModeloController::class, 'atualizarModelo'])
            ->add($authMiddleware);
        $app->patch('/configuracao/documentos/modelo/{id}', [DocumentoModeloController::class, 'alterarGlobalidade'])
            ->add($authMiddleware);
        $app->delete('/configuracao/documentos/modelo/{id}', [DocumentoModeloController::class, 'excluirModelo'])
            ->add($authMiddleware);
    },
];
