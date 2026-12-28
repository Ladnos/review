<?php

declare(strict_types=1);

require_once __DIR__.'/solution.php';

interface LoggerStub {}
final class FileLoggerStub implements LoggerStub {}
final class ReportStub
{
    public function __construct(public LoggerStub $logger, public int $limit = 10) {}
}
final class NeedsScalarStub
{
    public function __construct(public string $dsn) {}
}
final class CycleA
{
    public function __construct(CycleB $b) {}
}
final class CycleB
{
    public function __construct(CycleA $a) {}
}

final class SolutionTest extends PHPUnit\Framework\TestCase
{
    public function test_autowiring_and_defaults(): void
    {
        $container = new Container;
        $container->bind(LoggerStub::class, FileLoggerStub::class);

        $report = $container->get(ReportStub::class);

        $this->assertInstanceOf(FileLoggerStub::class, $report->logger);
        $this->assertSame(10, $report->limit);
        $this->assertNotSame($container->get(LoggerStub::class), $container->get(LoggerStub::class));
    }

    public function test_singleton_and_closure(): void
    {
        $container = new Container;
        $container->singleton(LoggerStub::class, FileLoggerStub::class);
        $container->bind(ReportStub::class, fn (Container $c): ReportStub => new ReportStub($c->get(LoggerStub::class), 5));

        $this->assertSame($container->get(LoggerStub::class), $container->get(LoggerStub::class));
        $this->assertSame(5, $container->get(ReportStub::class)->limit);
        $this->assertSame($container->get(ReportStub::class)->logger, $container->get(LoggerStub::class));
    }

    public function test_cycle_is_reported_every_time(): void
    {
        $container = new Container;
        foreach ([1, 2] as $attempt) {
            try {
                $container->get(CycleA::class);
                $this->fail('Ожидалось исключение');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('CycleB', $e->getMessage());
            }
        }
    }

    public function test_scalar_without_default(): void
    {
        $this->expectException(RuntimeException::class);
        (new Container)->get(NeedsScalarStub::class);
    }

    public function test_interface_without_binding(): void
    {
        $this->expectException(RuntimeException::class);
        (new Container)->get(LoggerStub::class);
    }
}
