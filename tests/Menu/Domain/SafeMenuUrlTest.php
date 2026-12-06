<?php
declare(strict_types=1);
namespace CeibaCms\Tests\Menu\Domain;

use CeibaCms\Menu\Application\CreateMenuItem;
use CeibaCms\Menu\Application\UpdateMenuItem;
use CeibaCms\Menu\Domain\Repository\MenuRepositoryInterface;
use CeibaCms\Menu\Domain\SafeMenuUrl;
use CeibaCms\Menu\Presentation\CeibaMenuRenderer;
use CeibaCms\Support\Exceptions\InvalidMenuException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** AP-06: menu links accept only safe schemes, on save and on render. */
class SafeMenuUrlTest extends TestCase
{
    public static function allowed(): array
    {
        return [['https://academia.example.com/cursos'], ['http://x.test'], ['mailto:hola@x.test'], ['tel:+57 300 123'],
            ['/cursos?id=1'], ['#contacto'], ['#']];
    }

    public static function rejected(): array
    {
        return [['javascript:alert(1)'], ['JavaScript:alert(1)'], [' javascript:alert(1)'], ["java\tscript:alert(1)"],
            ['data:text/html,<script>alert(1)</script>'], ['vbscript:msgbox(1)'], ['//evil.example'], ['cursos'], ['']];
    }

    #[DataProvider('allowed')]
    public function testAllowedUrls(string $url): void
    {
        $this->assertTrue(SafeMenuUrl::isAllowed($url));
        $this->assertSame(trim($url), SafeMenuUrl::sanitize($url));
    }

    #[DataProvider('rejected')]
    public function testRejectedUrls(string $url): void
    {
        $this->assertFalse(SafeMenuUrl::isAllowed($url));
        $this->assertSame('#', SafeMenuUrl::sanitize($url));
    }

    public function testCreateAndUpdateRejectJavascript(): void
    {
        $repo = $this->createMock(MenuRepositoryInterface::class);
        $repo->expects($this->never())->method('saveMenuItem');
        $repo->expects($this->never())->method('updateMenuItem');

        try {
            (new CreateMenuItem($repo))->execute(['menu_id' => 1, 'label' => 'X', 'url' => 'javascript:alert(1)']);
            $this->fail('Create accepted javascript:');
        } catch (InvalidMenuException) {
        }
        $this->expectException(InvalidMenuException::class);
        (new UpdateMenuItem($repo))->execute('1', ['url' => 'data:text/html,x']);
    }

    public function testRendererNeverEmitsUnsafeSchemesFromTheDatabase(): void
    {
        $html = (new CeibaMenuRenderer())->render([
            ['type' => 'link', 'label' => 'Bad', 'url' => 'javascript:alert(1)'],
            ['type' => 'dropdown', 'label' => 'Menu', 'url' => '#', 'children' => [
                ['type' => 'link', 'label' => 'Child', 'url' => 'vbscript:x'],
            ]],
            ['type' => 'mega', 'label' => 'Mega', 'url' => '#', 'children' => [['label' => 'c']], 'mega' => ['sections' => [
                ['title' => 'S', 'links' => [['label' => 'L', 'url' => 'data:text/html,x', 'description' => '']]],
            ]]],
            ['type' => 'link', 'label' => 'Ok', 'url' => '/cursos'],
        ]);

        $this->assertStringNotContainsStringIgnoringCase('javascript:', $html);
        $this->assertStringNotContainsStringIgnoringCase('vbscript:', $html);
        $this->assertStringNotContainsStringIgnoringCase('data:', $html);
        $this->assertStringContainsString('href="/cursos"', $html);
    }
}
