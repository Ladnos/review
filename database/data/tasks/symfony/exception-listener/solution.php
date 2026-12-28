<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

final readonly class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(private LoggerInterface $logger) {}

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onException'];
    }

    public function onException(ExceptionEvent $event): void
    {
        if (! str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();
        if ($exception instanceof HttpExceptionInterface) {
            $event->setResponse($this->error($exception->getMessage(), $exception->getStatusCode(), $exception->getHeaders()));

            return;
        }

        $this->logger->error('Необработанная ошибка API', ['exception' => $exception]);
        $event->setResponse($this->error('Внутренняя ошибка', 500));
    }

    /** @param array<string, string> $headers */
    private function error(string $message, int $status, array $headers = []): JsonResponse
    {
        $response = new JsonResponse(status: $status, headers: $headers);

        return $response
            ->setEncodingOptions($response->getEncodingOptions() | JSON_UNESCAPED_UNICODE)
            ->setData(['error' => $message]);
    }
}
