<?php

declare(strict_types=1);

require_once __DIR__.'/solution.php';

use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

final class MemoryLogger extends AbstractLogger
{
    /** @var list<array{0: mixed, 1: array<mixed>}> */
    public array $records = [];

    public function log($level, string|Stringable $message, array $context = []): void
    {
        $this->records[] = [$level, $context];
    }
}

final class SolutionTest extends TestCase
{
    private MemoryLogger $logger;

    private function handle(string $path, Throwable $exception): ?Response
    {
        $this->logger = new MemoryLogger;
        $dispatcher = new EventDispatcher;
        $dispatcher->addSubscriber(new ApiExceptionSubscriber($this->logger));
        $kernel = $this->createStub(HttpKernelInterface::class);
        $event = new ExceptionEvent($kernel, Request::create($path), HttpKernelInterface::MAIN_REQUEST, $exception);

        return $dispatcher->dispatch($event, KernelEvents::EXCEPTION)->getResponse();
    }

    public function test_http_exception(): void
    {
        $response = $this->handle('/api/tasks/9', new NotFoundHttpException('Задача не найдена'));

        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame('{"error":"Задача не найдена"}', $response->getContent());
        $this->assertSame([], $this->logger->records);
    }

    public function test_headers_are_kept(): void
    {
        $response = $this->handle('/api/tasks', new TooManyRequestsHttpException(30, 'Слишком часто'));

        $this->assertSame(429, $response->getStatusCode());
        $this->assertSame('30', $response->headers->get('Retry-After'));
    }

    public function test_internal_error_is_hidden_and_logged(): void
    {
        $exception = new RuntimeException('SQLSTATE: password=secret');
        $response = $this->handle('/api/tasks', $exception);

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame('{"error":"Внутренняя ошибка"}', $response->getContent());
        $this->assertSame('error', $this->logger->records[0][0]);
        $this->assertSame($exception, $this->logger->records[0][1]['exception']);
    }

    public function test_other_pages_are_untouched(): void
    {
        $this->assertNull($this->handle('/apiary', new NotFoundHttpException('x')));
    }
}
