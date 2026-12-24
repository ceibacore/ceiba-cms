<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Http;

use CeibaCms\Http\Controllers\HomeController;
use CeibaCms\Http\Controllers\PageRenderController;
use CeibaCms\Http\Controllers\PublicSiteController;
use CeibaCms\Localization\Application\LocaleResolver;
use CeibaCms\Page\Application\GetPageBySlug;
use CeibaCms\PageBuilder\Domain\Service\BladeRendererInterface;
use CeibaCms\PageBuilder\Domain\Service\LayoutRenderer;
use CeibaCms\Routing\Domain\Repository\ReservedPathRepositoryInterface;
use CeibaCms\Routing\Domain\Service\ReservedPathChecker;
use CeibaCms\Tests\Page\Localized\LocalizedPagesTestCase;

/** The module's own adapter, without Campus or Core. */
final class PublicSiteControllerTest extends LocalizedPagesTestCase
{
    protected function tearDown(): void
    {
        unset($_COOKIE['ceiba_locale'], $_SERVER['HTTP_ACCEPT_LANGUAGE']);
        $_GET = [];
        http_response_code(200);
    }

    public function testDrawsTheVersionTheNoticeAndTheSwitcher(): void
    {
        $this->published(['es' => 'precios', 'en' => 'pricing']);
        $this->published(['es' => 'solo-es']);

        $html = $this->get('/en/pricing');
        self::assertStringContainsString('<html lang="en">', $html);
        self::assertStringContainsString('<title>Pricing</title>', $html);
        self::assertStringContainsString('class="cms-lang cms-lang-floating"', $html);
        self::assertStringContainsString('.cms-lang ul', $html);

        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en-US,en;q=0.9';
        $html = $this->get('/solo-es');
        self::assertStringContainsString('<html lang="es">', $html);
        self::assertStringContainsString('<header role="banner" lang="en">', $html);
        self::assertStringContainsString('cms-locale-notice', $html);
    }

    public function testReservedPathsStayReservedBehindALanguage(): void
    {
        $this->pages->save(['title' => 'Trap', 'slug' => 'admin/trap', 'status' => 'published', 'locale' => 'en']);
        foreach (['/admin/trap', '/en/admin/trap'] as $path) {
            self::assertStringNotContainsString('Trap', $this->get($path), $path);
            self::assertSame(404, http_response_code());
        }
    }

    private function get(string $path): string
    {
        http_response_code(200);
        $renderer = $this->createMock(BladeRendererInterface::class);
        $renderer->method('renderPage')->willReturn('<p>content</p>');
        $bySlug = new GetPageBySlug($this->pages);
        $pages = new PageRenderController($bySlug, $renderer, layoutRenderer: new LayoutRenderer(), localizedSite: $this->site());
        $reserved = $this->createMock(ReservedPathRepositoryInterface::class);
        ob_start();
        @(new PublicSiteController($this->site(), new LocaleResolver($this->directory()), $pages, new HomeController($bySlug, $pages),
            new ReservedPathChecker($reserved)))->show($path);

        return (string) ob_get_clean();
    }
}
