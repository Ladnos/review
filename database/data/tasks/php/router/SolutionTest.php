<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router;
        $this->router->add('GET', '/users/{id}', fn (string $id): string => "user $id");
        $this->router->add('GET', '/users/me', fn (): string => 'me');
        $this->router->add('DELETE', '/users/{id}', fn (string $id): string => "deleted $id");
        $this->router->add('GET', '/users/{user}/posts/{post}', fn (string $user, string $post): string => "$user/$post");
        $this->router->add('GET', '/robots.txt', fn (): string => 'robots');
        $this->router->add('GET', '/files.{ext}', fn (string $ext): string => $ext);
    }

    public function test_static_and_parameters(): void
    {
        $this->assertSame('user 42', $this->router->dispatch('GET', '/users/42?page=2'));
        $this->assertSame('me', $this->router->dispatch('GET', '/users/me'));
        $this->assertSame('deleted 7', $this->router->dispatch('DELETE', '/users/7'));
        $this->assertSame('1/9', $this->router->dispatch('GET', '/users/1/posts/9'));
    }

    public function test_decodes_parameter_after_matching(): void
    {
        $this->assertSame('user a b', $this->router->dispatch('GET', '/users/a%20b'));
        $this->assertSame('user a/b', $this->router->dispatch('GET', '/users/a%2Fb'));
    }

    public function test_special_characters_are_literal(): void
    {
        $this->assertSame('css', $this->router->dispatch('GET', '/files.css'));
        $this->expectException(NotFound::class);
        $this->router->dispatch('GET', '/filesXcss');
    }

    public function test_method_not_allowed(): void
    {
        try {
            $this->router->dispatch('POST', '/users/5');
            $this->fail('Ожидалось исключение');
        } catch (MethodNotAllowed $e) {
            $this->assertEqualsCanonicalizing(['GET', 'DELETE'], $e->allowed);
        }
    }

    public function test_not_found(): void
    {
        $this->expectException(NotFound::class);
        $this->router->dispatch('GET', '/nothing');
    }
}
