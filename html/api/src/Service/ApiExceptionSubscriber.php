<?php

namespace App\Service;

use Doctrine\DBAL\Exception\ConstraintViolationException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => ['onKernelException', 0],
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPathInfo();
        if ($path !== '/api' && !str_starts_with($path, '/api/')) {
            return;
        }

        $exception = $event->getThrowable();
        $statusCode = $this->getStatusCode($exception);

        $context = [
            'exception' => $exception,
            'status' => $statusCode,
            'path' => $path,
        ];

        if ($statusCode >= 500) {
            $this->logger->error('Unhandled API exception.', $context);
        } else {
            $this->logger->warning('API request failed.', $context);
        }

        $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];
        $event->setResponse(new JsonResponse(
            ['error' => $this->getPublicMessage($statusCode)],
            $statusCode,
            $headers,
        ));
    }

    private function getStatusCode(\Throwable $exception): int
    {
        if ($exception instanceof ConstraintViolationException) {
            return JsonResponse::HTTP_UNPROCESSABLE_ENTITY;
        }
        if ($exception instanceof AccessDeniedException) {
            return JsonResponse::HTTP_FORBIDDEN;
        }
        if ($exception instanceof AuthenticationException) {
            return JsonResponse::HTTP_UNAUTHORIZED;
        }
        if ($exception instanceof HttpExceptionInterface) {
            return $exception->getStatusCode();
        }

        return JsonResponse::HTTP_INTERNAL_SERVER_ERROR;
    }

    private function getPublicMessage(int $statusCode): string
    {
        return match ($statusCode) {
            JsonResponse::HTTP_BAD_REQUEST => 'Invalid request.',
            JsonResponse::HTTP_UNAUTHORIZED => 'Authentication required or invalid.',
            JsonResponse::HTTP_FORBIDDEN => 'Access denied.',
            JsonResponse::HTTP_NOT_FOUND => 'Resource not found.',
            JsonResponse::HTTP_UNPROCESSABLE_ENTITY => 'The submitted data is invalid.',
            default => $statusCode >= 500 ? 'Internal server error.' : 'Request failed.',
        };
    }
}
