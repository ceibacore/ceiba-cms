<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Localization;

use PHPUnit\Framework\TestCase;

class TranslationLoaderTest extends TestCase
{
    public function testLoaderIsDefined(): void
    {
        if (!class_exists(\Illuminate\Translation\FileLoader::class)) {
            $this->markTestSkipped('Illuminate Translation is not installed in standalone environment.');
        }

        $this->assertTrue(class_exists(\CeibaCms\Support\Translation\DatabaseTranslationLoader::class));
        $this->assertTrue(class_exists(\CeibaCms\Support\Translation\TranslationServiceProvider::class));
    }

    public function testDatabaseTranslationLoaderExtendsFileLoader(): void
    {
        if (!class_exists(\Illuminate\Translation\FileLoader::class)) {
            $this->markTestSkipped('Illuminate Translation is not installed in standalone environment.');
        }

        $filesMock = $this->createMock(\Illuminate\Filesystem\Filesystem::class);
        $repoMock = $this->createMock(\CeibaCms\Localization\Domain\Repository\TranslationRepositoryInterface::class);

        $loader = new \CeibaCms\Support\Translation\DatabaseTranslationLoader($filesMock, 'path/to/lang');
        $loader->setTranslationRepository($repoMock);

        $this->assertInstanceOf(\Illuminate\Translation\FileLoader::class, $loader);
    }

    public function testLoaderResolvesTheRepositoryOnEveryLoad(): void
    {
        if (!class_exists(\Illuminate\Translation\FileLoader::class)) {
            $this->markTestSkipped('Illuminate Translation is not installed in standalone environment.');
        }

        $filesMock = $this->createMock(\Illuminate\Filesystem\Filesystem::class);
        $loader = new \CeibaCms\Support\Translation\DatabaseTranslationLoader($filesMock, 'path/to/lang');
        $calls = 0;
        $loader->setTranslationRepositoryResolver(function () use (&$calls) {
            $calls++;
            throw new \RuntimeException('CMS not configured');
        });

        $this->assertSame([], $loader->load('es', 'missing'));
        $this->assertSame([], $loader->load('es', 'missing'));
        $this->assertSame(2, $calls);
    }

    public function testProviderReadsTheHostBindingAtLoadTime(): void
    {
        if (!class_exists(\Illuminate\Container\Container::class)) {
            $this->markTestSkipped('Illuminate Container is not installed in standalone environment.');
        }

        $app = new \Illuminate\Container\Container();
        $app->instance('files', $this->createMock(\Illuminate\Filesystem\Filesystem::class));
        $app->instance('path.lang', 'path/to/lang');
        $provider = new \CeibaCms\Support\Translation\TranslationServiceProvider($app);
        (new \ReflectionMethod($provider, 'registerLoader'))->invoke($provider);
        $loader = $app->make('translation.loader');

        $resolved = 0;
        $app->bind('ceiba-cms', function () use (&$resolved) {
            $resolved++;
            return ['repositories' => []];
        });
        $loader->load('es', 'missing');

        $this->assertSame(1, $resolved, 'The binding registered after the loader must be used on load.');
    }
}
