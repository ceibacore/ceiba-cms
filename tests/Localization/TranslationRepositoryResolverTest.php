<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Localization;

use CeibaCms\Localization\Domain\Repository\TranslationRepositoryInterface;
use CeibaCms\Support\Translation\TranslationRepositoryResolver;
use PHPUnit\Framework\TestCase;

/**
 * The translation repository comes from the host's 'ceiba-cms' binding when bound, else from the fallback, and is
 * looked up again on every call.
 */
final class TranslationRepositoryResolverTest extends TestCase
{
    public function testUsesTheHostBindingWhenBound(): void
    {
        $hostRepo = $this->createMock(TranslationRepositoryInterface::class);
        $app = $this->host(['ceiba-cms' => fn () => ['repositories' => ['translation' => $hostRepo]]]);
        $resolver = new TranslationRepositoryResolver($app, fn () => $this->fail('fallback must not be used'));

        $this->assertSame($hostRepo, $resolver());
    }

    public function testFallsBackWhenTheHostDoesNotBindTheCms(): void
    {
        $fallbackRepo = $this->createMock(TranslationRepositoryInterface::class);
        $resolver = new TranslationRepositoryResolver(
            $this->host([]),
            fn () => ['repositories' => ['translation' => $fallbackRepo]],
        );

        $this->assertSame($fallbackRepo, $resolver());
    }

    public function testFallsBackWithoutAHostContainer(): void
    {
        $fallbackRepo = $this->createMock(TranslationRepositoryInterface::class);
        $resolver = new TranslationRepositoryResolver(null, fn () => ['repositories' => ['translation' => $fallbackRepo]]);

        $this->assertSame($fallbackRepo, $resolver());
    }

    public function testResolvesAgainOnEveryCall(): void
    {
        $first = $this->createMock(TranslationRepositoryInterface::class);
        $second = $this->createMock(TranslationRepositoryInterface::class);
        $current = $first;
        $app = $this->host(['ceiba-cms' => function () use (&$current) {
            return ['repositories' => ['translation' => $current]];
        }]);
        $resolver = new TranslationRepositoryResolver($app);

        $this->assertSame($first, $resolver());
        $current = $second;
        $this->assertSame($second, $resolver());
    }

    public function testReturnsNullWhenTheContainerHasNoTranslationRepository(): void
    {
        $app = $this->host(['ceiba-cms' => fn () => ['repositories' => ['translation' => new \stdClass()]]]);

        $this->assertNull((new TranslationRepositoryResolver($app))());
        $this->assertNull((new TranslationRepositoryResolver(null, fn () => []))());
    }

    /** @param array<string, callable> $bindings */
    private function host(array $bindings): object
    {
        return new class($bindings) {
            /** @param array<string, callable> $bindings */
            public function __construct(private array $bindings) {}

            public function bound(string $abstract): bool
            {
                return isset($this->bindings[$abstract]);
            }

            public function make(string $abstract): mixed
            {
                return ($this->bindings[$abstract])();
            }
        };
    }
}
