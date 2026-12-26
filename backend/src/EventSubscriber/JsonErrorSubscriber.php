<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * CdC : « Un format d'erreur JSON unique, pour que React affiche les messages. »
 *
 * Sans ceci, le framework renvoie une page HTML pour :
 *   - 404 : route inconnue  (GET /api/inexistant)
 *   - 403 : rôle insuffisant (adhérent sur une route admin)
 *   - 405 : mauvaise méthode HTTP
 * Ici, TOUTE erreur sous /api devient : { "error": "..." } + le bon code HTTP.
 */
class JsonErrorSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        // Priorité basse : on s'exécute APRÈS le listener de sécurité
        // (il a déjà positionné le code 401/403), on convertit sa réponse en JSON.
        return [
            KernelEvents::EXCEPTION => ['onKernelException', -128],
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();

        // On ne touche qu'à l'API : les pages HTML du profiler restent intactes
        if (!str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        $exception = $event->getThrowable();
        $status = $exception instanceof HttpExceptionInterface
            ? $exception->getStatusCode()
            : Response::HTTP_INTERNAL_SERVER_ERROR;

        $event->setResponse(new JsonResponse(
            ['error' => $this->messageFor($status)],
            $status,
            ['Content-Type' => 'application/json']
        ));
    }

    private function messageFor(int $status): string
    {
        return match ($status) {
            Response::HTTP_BAD_REQUEST => 'Requête invalide.',
            Response::HTTP_UNAUTHORIZED => 'Authentification requise : jeton absent ou expiré.',
            Response::HTTP_FORBIDDEN => 'Accès refusé : rôle insuffisant.',
            Response::HTTP_NOT_FOUND => 'Ressource introuvable.',
            Response::HTTP_METHOD_NOT_ALLOWED => 'Méthode HTTP non autorisée pour cette route.',
            default => 'Erreur interne du serveur.',
        };
    }
}
