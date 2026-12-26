<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Sert l'application React (build dans public/) pour toutes les routes
 * qui ne sont pas de l'API : /login, /livres/46, /admin/emprunts…
 * Sans ceci, un refresh sur /login renverrait un 404 (SPA = Single Page App).
 */
class SpaController
{
    /**
     * @param string|null $path Chemin demandé (null pour la racine /)
     */
    #[Route('/{path}', name: 'spa', requirements: ['path' => '^(?!api/|_profiler|_wdt|assets/).+$'])]
    #[Route('/', name: 'spa_home', priority: -1)]
    public function __invoke(?string $path, Request $request): Response
    {
        $index = __DIR__ . '/../../public/index.html';

        if (!is_file($index)) {
            throw new NotFoundHttpException('Frontend non construit (npm run build).');
        }

        // Les requêtes non-GET sur une route inconnue restent des erreurs JSON.
        if (!$request->isMethod('GET') && !$request->isMethod('HEAD')) {
            throw new NotFoundHttpException();
        }

        return new Response(
            file_get_contents($index),
            Response::HTTP_OK,
            ['Content-Type' => 'text/html; charset=utf-8']
        );
    }
}
