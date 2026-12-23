<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Page\Localized;

use CeibaCms\Page\Localized\PageAddress;
use PHPUnit\Framework\Attributes\DataProvider;

final class ResolvePageAddressTest extends LocalizedPagesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->settings['content_routes'] = '{"module:cursos":{"prefix":"cursos","search":false}}';
        $this->published(['es' => 'home', 'en' => 'home']);
        $this->published(['es' => 'precios', 'en' => 'pricing']);
        $this->published(['es' => 'contacto', 'en' => 'contacto']);
        $this->published(['es' => 'solo-es']);
        $this->published(['en' => 'offers/internet']);
    }

    /** @return iterable<string, array{0: string, 1: string, 2: string}> path, preferred language, answer */
    public static function addresses(): iterable
    {
        yield 'default language' => ['/precios', 'es', 'page es precios'];
        yield 'language that is not active' => ['/precios', 'fr', 'page es precios'];
        yield 'preferred version exists' => ['/precios', 'en', '302 /en/pricing'];
        yield 'preferred version is missing' => ['/solo-es', 'en', 'page es solo-es notice en'];
        yield 'the path wins over the preference' => ['/en/pricing', 'es', 'page en pricing'];
        yield 'another address in that language' => ['/en/precios', 'es', '302 /en/pricing'];
        yield 'no version in the language of the path' => ['/en/solo-es', 'es', 'page es solo-es notice en'];
        yield 'default language with prefix' => ['/es/precios', 'en', '301 /precios'];
        yield 'default prefix, address of another language' => ['/es/pricing', 'en', '301 /precios'];
        yield 'address of another language without prefix' => ['/pricing', 'es', '302 /precios'];
        yield 'same address in both languages' => ['/contacto', 'en', '302 /en/contacto'];
        yield 'only in another language' => ['/offers/internet', 'es', 'page en offers/internet notice es'];
        yield 'home' => ['/', 'es', 'page es home'];
        yield 'home of the preferred language' => ['/', 'en', '302 /en'];
        yield 'home with prefix' => ['/en', 'es', 'page en home'];
        yield 'default prefix, not a page' => ['/es/cursos', 'en', '301 /cursos'];
        yield 'home with the default prefix' => ['/es', 'es', '301 /'];
        yield 'home by its slug' => ['/home', 'es', 'page es home'];
        yield 'home by its slug with prefix' => ['/en/home', 'es', 'page en home'];
        yield 'module with prefix' => ['/en/cursos', 'es', 'other en /cursos'];
        yield 'nothing there' => ['/en/nothing', 'es', 'other en /nothing'];
        yield 'language that is not active in the path' => ['/fr/precios', 'es', 'other es /fr/precios'];
        yield 'not a language' => ['/en-us/precios', 'es', 'other es /en-us/precios'];
    }

    #[DataProvider('addresses')]
    public function testAnswersTheAddressTable(string $path, string $preferred, string $expected): void
    {
        self::assertSame($expected, $this->describe($this->site()->resolve($path, $preferred)));
    }

    #[DataProvider('addresses')]
    public function testNoAddressRedirectsMoreThanTwice(string $path, string $preferred): void
    {
        for ($hops = 0; ($address = $this->site()->resolve($path, $preferred))->kind === PageAddress::REDIRECT; $hops++) {
            self::assertLessThan(2, $hops, $path);
            $path = (string) $address->location;
        }
        self::assertLessThanOrEqual(2, $hops);
    }

    public function testTheModeOfThePageWinsOverTheModeOfTheSite(): void
    {
        $this->settings['missing_locale_mode'] = 'silent';
        self::assertFalse($this->site()->resolve('/solo-es', 'en')->notice);

        $this->published(['es' => 'hidden'], 'not_found');
        self::assertSame(PageAddress::NOT_FOUND, $this->site()->resolve('/en/hidden', 'es')->kind);
        self::assertSame(PageAddress::NOT_FOUND, $this->site()->resolve('/hidden', 'en')->kind);
        self::assertSame(PageAddress::PAGE, $this->site()->resolve('/hidden', 'es')->kind);
    }

    public function testADisabledLanguageStopsServingItsVersionsWithoutDeletingThem(): void
    {
        $this->languages[1]['is_active'] = 0;

        self::assertSame('other es /en/pricing', $this->describe($this->site()->resolve('/en/pricing', 'en')));
        self::assertSame('other es /pricing', $this->describe($this->site()->resolve('/pricing', 'en')));
        self::assertSame(['es' => '/precios'], $this->site()->resolve('/precios', 'en')->alternates);
        self::assertNotNull($this->pages->findPublishedVersion('pricing', 'en'));
    }

    public function testOldAddressesStillAnswerWhenTheDefaultLanguageChanges(): void
    {
        $this->settings['site_language'] = 'en';

        self::assertSame('302 /es/precios', $this->describe($this->site()->resolve('/precios', 'es')));
        self::assertSame('302 /pricing', $this->describe($this->site()->resolve('/precios', 'en')));
        self::assertSame('301 /pricing', $this->describe($this->site()->resolve('/en/pricing', 'en')));
    }

    public function testADraftIsNotAnAlternative(): void
    {
        $page = $this->published(['es' => 'borrador'])['es'];
        $this->versions()->create($page, 'en');

        $address = $this->site()->resolve('/borrador', 'en');
        self::assertSame(['es' => '/borrador'], $address->alternates);
        self::assertTrue($address->notice);
    }

    public function testAHostWithItsOwnHomeKeepsIt(): void
    {
        self::assertSame('other es /', $this->describe($this->site()->resolve('/', 'es', false)));
        self::assertSame('other en /', $this->describe($this->site()->resolve('/en', 'es', false)));
        self::assertSame('/home', $this->site()->resolve('/home', 'es', false)->canonical());
    }

    public function testCanonicalAddresses(): void
    {
        self::assertSame('/', $this->site()->resolve('/home', 'es')->canonical());
        self::assertSame('/en/pricing', $this->site()->resolve('/en/pricing', 'es')->canonical());
        self::assertSame('/solo-es', $this->site()->resolve('/en/solo-es', 'es')->canonical());
        self::assertSame('/cursos', $this->site()->resolve('/en/cursos', 'es')->canonical());
    }

    private function describe(PageAddress $a): string
    {
        return match ($a->kind) {
            PageAddress::REDIRECT => "{$a->status} {$a->location}",
            PageAddress::PAGE => "page {$a->page['locale']} {$a->page['slug']}" . ($a->notice ? " notice {$a->locale}" : ''),
            default => "{$a->kind} {$a->locale} {$a->path}",
        };
    }
}
