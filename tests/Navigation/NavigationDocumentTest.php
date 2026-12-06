<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Navigation;

use CeibaCms\Navigation\Domain\InvalidNavigation;
use CeibaCms\Navigation\Domain\NavigationDocument;
use CeibaCms\Navigation\Domain\NavigationLinks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** AP-10: the navigation document refuses anything unsafe or out of limits, with the field's path. */
class NavigationDocumentTest extends TestCase
{
    public static function item(string $id, array $over = []): array
    {
        return $over + ['id' => $id, 'labels' => ['es' => 'Enlace ' . $id, 'en' => ''], 'link' => ['kind' => 'page', 'value' => '/' . $id],
            'icon' => '', 'visibility' => 'all', 'scope' => 'both', 'newTab' => false, 'children' => []];
    }

    public function testDefaultsAreValidAndRoundTrip(): void
    {
        $doc = NavigationDocument::defaults();
        $this->assertSame($doc, NavigationDocument::normalize($doc));
        $this->assertSame(['home', 'courses', 'store', 'my'], array_column($doc['main'], 'id'));
        $this->assertSame(['kind' => 'store', 'value' => ''], $doc['main'][2]['link']);
        $this->assertSame('auth', $doc['main'][3]['visibility']);
    }

    public function testDefaultsCarryTheFooterTemplate(): void
    {
        $footer = NavigationDocument::defaults()['footer'];
        $this->assertSame(['footer-academy', 'footer-account'], array_column($footer['columns'], 'id'));
        $this->assertSame(['footer-home', 'footer-courses', 'footer-store'], array_column($footer['columns'][0]['items'], 'id'));
        $this->assertSame(['auth', 'auth'], array_column($footer['columns'][1]['items'], 'visibility'));
        $this->assertSame(['email' => '', 'phone' => '', 'address' => ''], $footer['contact']);
        $this->assertSame('', $footer['copyright']);
    }

    public static function invalid(): array
    {
        $kids = array_map(fn (int $i) => self::item("c{$i}"), range(1, 11));
        return [
            'javascript link' => [['main' => [self::item('a', ['link' => ['kind' => 'url', 'value' => 'javascript:alert(1)']])]], 'main.0.link', 'INVALID_LINK'],
            'protocol-relative page' => [['main' => [self::item('a', ['link' => ['kind' => 'page', 'value' => '//evil.test']])]], 'main.0.link', 'INVALID_LINK'],
            'unknown moodle area' => [['main' => [self::item('a', ['link' => ['kind' => 'moodle', 'value' => 'admin']])]], 'main.0.link', 'INVALID_LINK'],
            'empty dropdown' => [['main' => [self::item('a', ['link' => ['kind' => 'none', 'value' => '']])]], 'main.0.link', 'DROPDOWN_NEEDS_CHILDREN'],
            'three levels' => [['main' => [self::item('a', ['children' => [self::item('b', ['children' => [self::item('c')]])]])]], 'main.0.children.0.children', 'TOO_DEEP'],
            'too many children' => [['main' => [self::item('a', ['children' => $kids])]], 'main.0.children', 'TOO_MANY'],
            'too many root links' => [['main' => array_map(fn (int $i) => self::item("r{$i}"), range(1, 9))], 'main', 'TOO_MANY'],
            'duplicate id' => [['main' => [self::item('a'), self::item('a')]], 'main.1.id', 'DUPLICATE_ID'],
            'unknown icon' => [['main' => [self::item('a', ['icon' => 'skull'])]], 'main.0.icon', 'UNKNOWN_ICON'],
            'missing label' => [['main' => [self::item('a', ['labels' => ['es' => ' ']])]], 'main.0.labels.es', 'REQUIRED'],
            'bad visibility' => [['main' => [self::item('a', ['visibility' => 'admins'])]], 'main.0.visibility', 'INVALID_VALUE'],
            'five columns' => [['footer' => ['columns' => array_map(fn (int $i) => ['id' => "k{$i}", 'title' => ['es' => 'C'], 'items' => []], range(1, 5))]], 'footer.columns', 'TOO_MANY'],
            'nested footer link' => [['footer' => ['columns' => [['id' => 'k', 'title' => ['es' => 'C'], 'items' => [self::item('a', ['children' => [self::item('b')]])]]]]], 'footer.columns.0.items.0.children', 'TOO_DEEP'],
            'http social' => [['footer' => ['socials' => [['network' => 'facebook', 'url' => 'http://facebook.com/x']]]], 'footer.socials.0.url', 'INVALID_LINK'],
            'unknown network' => [['footer' => ['socials' => [['network' => 'myspace', 'url' => 'https://myspace.com/x']]]], 'footer.socials.0.network', 'INVALID_VALUE'],
            'bad email' => [['footer' => ['contact' => ['email' => 'not-an-email']]], 'footer.contact.email', 'INVALID_VALUE'],
        ];
    }

    #[DataProvider('invalid')]
    public function testInvalidDocumentsAreRefusedWithTheirPath(array $doc, string $path, string $reason): void
    {
        try {
            NavigationDocument::normalize(['v' => 1] + $doc);
            $this->fail('Accepted');
        } catch (InvalidNavigation $e) {
            $this->assertSame([$path, $reason], [$e->path, $e->reason]);
        }
    }

    public function testAValidDropdownWithMoodleCategoryAndSafeUrl(): void
    {
        $doc = NavigationDocument::normalize(['v' => 1, 'main' => [self::item('cursos', ['link' => ['kind' => 'none', 'value' => 'x'], 'children' => [
            self::item('prog', ['link' => ['kind' => 'moodle', 'value' => 'category:12']]),
            self::item('mail', ['link' => ['kind' => 'url', 'value' => 'mailto:hola@x.test'], 'scope' => 'cms']),
        ]])], 'extra' => 'dropped']);

        $this->assertSame(['kind' => 'none', 'value' => ''], $doc['main'][0]['link']);
        $this->assertArrayNotHasKey('extra', $doc);
        $this->assertSame(['columns' => [], 'socials' => [], 'contact' => ['email' => '', 'phone' => '', 'address' => ''], 'legal' => '', 'copyright' => ''], $doc['footer']);
    }

    public function testTheStoreLinkIsTheAcademyMarketplaceOnBothSides(): void
    {
        $doc = NavigationDocument::normalize(['v' => 1, 'main' => [self::item('tienda', ['link' => ['kind' => 'store', 'value' => '//evil.test']])]]);
        $this->assertSame(['kind' => 'store', 'value' => ''], $doc['main'][0]['link'], 'Any value is dropped: the target is fixed');

        $links = new NavigationLinks('http://academia.test/', 'http://academia.test/academy');
        $this->assertSame('/marketplace', $links->href($doc['main'][0]['link'], false));
        $this->assertSame('http://academia.test/marketplace', $links->href($doc['main'][0]['link'], true));
    }
}
