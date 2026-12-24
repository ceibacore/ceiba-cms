<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Page\Localized;

use CeibaCms\Page\Localized\LocalizedLinks;
use CeibaCms\Page\Localized\PageSitemap;
use CeibaCms\PageBuilder\Domain\Service\LayoutRenderer;

final class LocalizedSiteTest extends LocalizedPagesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->settings['content_routes'] = '{"module:cursos":{"prefix":"cursos","search":false}}';
        $this->published(['es' => 'home', 'en' => 'home']);
        $this->published(['es' => 'precios', 'en' => 'pricing']);
        $this->published(['es' => 'solo-es']);
    }

    public function testOnlyAddressesOfTheCmsChange(): void
    {
        $links = $this->links();
        foreach ([
            '/' => '/en', '/precios' => '/en/pricing', '/precios/' => '/en/pricing', '/precios?plan=1&a=2#top' => '/en/pricing?plan=1&a=2#top',
            '/solo-es' => '/en/solo-es', '/cursos' => '/en/cursos', '/cursos/php' => '/en/cursos/php',
        ] as $from => $to) {
            self::assertSame($to, $links->url($from), $from);
        }
        foreach (['/marketplace', '/en/pricing', '/es/precios', '/storage/precios.pdf', '/precios-2', '/preciosos', '//evil.test/precios', '#precios', '?a=1'] as $same) {
            self::assertSame($same, $links->url($same), $same);
        }
    }

    public function testOddHtmlIsLeftAsItIs(): void
    {
        $links = $this->links();
        $same = '<script>var a = \'<a href="/precios">\';</script><!-- <a href="/precios"> --><textarea><a href="/precios"></textarea>'
            . '<a data-href="/precios">x</a><a href=/precios>x</a><a href="https://x.test/precios">x</a><a href="/precios" data-cms-lang>x</a>'
            . '<abbr href="/precios">x</abbr><link href="/precios"><a href="/precios';
        self::assertSame($same, $links->apply($same));
        self::assertSame("<A class='a>b' HREF='/en/pricing' title=\"/precios\">/precios</A>",
            $links->apply("<A class='a>b' HREF='/precios' title=\"/precios\">/precios</A>"));
        self::assertSame('<a href="/en/pricing?a=1&amp;b=2">x</a>', $links->apply('<a href="/precios?a=1&amp;b=2">x</a>'));
        $broken = '<a ' . str_repeat('x="', 20000);
        self::assertSame($broken, $links->apply($broken));
    }

    public function testNoticeSaysWhereThePageIsAvailableInTheReadersLanguage(): void
    {
        $page = $this->dress('/en/solo-es', 'es');
        self::assertStringContainsString('role="note" lang="en">This page is only available in <a href="/solo-es" hreflang="es" data-cms-lang>Spanish</a>.</div>', $page['html']);
        self::assertStringNotContainsString('cms-lang-floating', $page['html'], 'One version: no switcher');
        self::assertSame('<a href="/en/pricing">P</a>', $page['header']);
        self::assertStringNotContainsString('cms-locale-notice', $this->dress('/solo-es', 'es')['html']);
    }

    public function testTheSwitcherIsMadeOfPlainLinksAndCanBeTurnedOff(): void
    {
        $html = $this->dress('/precios', 'es')['html'];
        self::assertStringContainsString('<a href="/precios?lang=es" lang="es" hreflang="es" data-cms-lang aria-current="true">Español</a>', $html);
        self::assertStringContainsString('<a href="/en/pricing?lang=en" lang="en" hreflang="en" data-cms-lang>English</a>', $html);
        $this->settings['language_switcher'] = 'off';
        self::assertStringNotContainsString('cms-lang', $this->dress('/precios', 'es')['html']);
        $placed = $this->dress('/precios', 'es', '<div id="cms-language-switcher"></div>')['html'];
        self::assertSame(1, substr_count($placed, '<nav'), 'The author placed it, so it stays');
    }

    public function testLanguageNamesAreEscaped(): void
    {
        $this->languages[1]['label'] = '<img src=x onerror=alert(1)>"';
        $this->languages[] = ['code' => 'pt', 'label' => '<b>PT', 'is_active' => 1, 'is_default' => 0];
        $this->published(['pt' => 'so-pt']);
        foreach (['/precios', '/so-pt'] as $path) {
            $html = $this->dress($path, 'es')['html'];
            self::assertStringNotContainsString('<img', $html);
            self::assertStringNotContainsString('<b>', $html);
        }
    }

    public function testTheChoiceOfALanguageRedirectsOnlyInsideTheSite(): void
    {
        $site = $this->site();
        foreach ([['/en/pricing', 'es', '/precios'], ['/precios', 'en', '/en/pricing'], ['/en/cursos', 'es', '/cursos'], ['/solo-es', 'en', '/solo-es'], ['/', 'en', '/en'],
            ['//evil.test', 'en', '/evil.test'], ['/en//evil.test', 'es', '/evil.test'], ['/%2Fevil.test', 'en', '/evil.test'], ["/a\r\nX: 1", 'en', '/a%0D%0AX%3A%201']] as [$path, $lang, $location]) {
            self::assertSame(['locale' => $lang, 'location' => $location], $site->choose($path, $lang), $path);
        }
        foreach (['fr', '../', "en\r\n", '//evil.test', '', null, ['en']] as $invalid) {
            self::assertNull($site->choose('/precios', $invalid));
        }
    }

    public function testMetadataDescribesEveryPublishedVersion(): void
    {
        $site = $this->site();
        $meta = $site->meta($site->resolve('/en/pricing', 'es'), ['title' => 'P', 'canonical_url' => null], 'https://a.test/');
        self::assertSame('https://a.test/en/pricing', $meta['canonical_url']);
        self::assertSame(['es' => 'https://a.test/precios', 'en' => 'https://a.test/en/pricing', 'x-default' => 'https://a.test/precios'], $meta['hreflang']);
        self::assertSame('https://x.test/', $site->meta($site->resolve('/precios', 'es'), ['canonical_url' => 'https://x.test/'], 'https://a.test')['canonical_url']);
        self::assertArrayNotHasKey('hreflang', $site->meta($site->resolve('/solo-es', 'es'), [], 'https://a.test'));

        $html = (new LayoutRenderer())->render('<p>x</p>', '', '', [], ['title' => 'P', 'ui_lang' => 'en', 'hreflang' => $meta['hreflang']], lang: 'es');
        self::assertStringContainsString('<html lang="es">', $html);
        self::assertStringContainsString('<header role="banner" lang="en">', $html);
        self::assertStringContainsString('<link rel="alternate" hreflang="x-default" href="https://a.test/precios">', $html);
        self::assertStringNotContainsString('/api/public/languages', $html, 'F-1: that address does not exist');
    }

    public function testTheSitemapListsEveryVersionWithItsAlternates(): void
    {
        $entries = array_column((new PageSitemap($this->pages, $this->directory()))->entries(), 'alternates', 'path');
        ksort($entries);
        self::assertSame(['/', '/en', '/en/pricing', '/precios', '/solo-es'], array_keys($entries));
        self::assertSame(['es' => '/precios', 'en' => '/en/pricing', 'x-default' => '/precios'], $entries['/en/pricing']);
        self::assertSame([], $entries['/solo-es']);
        self::assertSame(['/', '/precios', '/solo-es'], array_column((new PageSitemap($this->pages, $this->directory()))->targets(), 'path'));
    }

    public function testASiteWithOneLanguageIsDrawnAsBefore(): void
    {
        $this->languages = [$this->languages[0]];
        $site = $this->site();
        $address = $site->resolve('/precios', 'en');
        $page = ['html' => '<a href="/precios">x</a>', 'header' => null, 'footer' => ''];
        self::assertSame($page, $site->dress($address, $page));
        self::assertSame(['/precios', '/'], [$address->canonical(), $site->resolve('/', 'es')->canonical()]);
        self::assertNull($site->choose('/precios', 'es'));
    }

    private function links(): LocalizedLinks
    {
        return new LocalizedLinks($this->site()->resolve('/en', 'es')->map, 'en', new \CeibaCms\DataSource\Application\ContentRoutes($this->settings()));
    }

    /** @return array{html: string, header: ?string, footer: string} */
    private function dress(string $path, string $preferred, string $html = '<p>x</p>'): array
    {
        $site = $this->site();

        return $site->dress($site->resolve($path, $preferred), ['html' => $html, 'header' => '<a href="/precios">P</a>', 'footer' => '']);
    }
}
