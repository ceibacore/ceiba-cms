<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Navigation;

use CeibaCms\Navigation\Application\ExportNavigation;
use CeibaCms\Navigation\Application\ManageNavigation;
use CeibaCms\Navigation\Domain\NavigationDocument;
use CeibaCms\Navigation\Presentation\NavigationWebRenderer;
use CeibaCms\Settings\Domain\Repository\SettingsRepositoryInterface;
use PHPUnit\Framework\TestCase;

/** AP-10/AP-12: draft → publish, the website drawing and the Moodle export of the same navigation. */
class NavigationPublishingTest extends TestCase
{
    private function settings(): SettingsRepositoryInterface
    {
        return new class implements SettingsRepositoryInterface {
            public array $rows = [];
            public function get(string $key, ?string $default = null): ?string { return $this->rows[$key] ?? $default; }
            public function set(string $key, ?string $value): void { $this->rows[$key] = $value; }
            public function all(): array { return $this->rows; }
        };
    }

    private function doc(): array
    {
        $i = fn (string $id, array $o = []) => NavigationDocumentTest::item($id, $o);
        return ['v' => 1, 'main' => [
            $i('home', ['labels' => ['es' => 'Inicio', 'en' => 'Home'], 'link' => ['kind' => 'page', 'value' => '/'], 'icon' => 'home']),
            $i('cursos', ['labels' => ['es' => 'Cursos', 'en' => ''], 'link' => ['kind' => 'none', 'value' => ''], 'children' => [
                $i('cat', ['labels' => ['es' => 'Programación <b>', 'en' => ''], 'link' => ['kind' => 'moodle', 'value' => 'category:3']]),
            ]]),
            $i('blog', ['labels' => ['es' => 'Blog', 'en' => ''], 'scope' => 'cms']),
            $i('my', ['labels' => ['es' => 'Mis cursos', 'en' => ''], 'link' => ['kind' => 'moodle', 'value' => 'my'], 'visibility' => 'auth']),
            $i('join', ['labels' => ['es' => 'Únete', 'en' => ''], 'visibility' => 'guest', 'scope' => 'moodle']),
        ], 'footer' => ['columns' => [['id' => 'legal', 'title' => ['es' => 'Legal', 'en' => 'Legal'], 'items' => [$i('priv', ['labels' => ['es' => 'Privacidad', 'en' => '']])]]],
            'socials' => [['network' => 'instagram', 'url' => 'https://instagram.com/academia']],
            'contact' => ['email' => 'hola@academia.test', 'phone' => '+57 300 1', 'address' => ''], 'legal' => "NIT 1\n<script>", 'copyright' => '© {year} Academia']];
    }

    public function testDraftPublishAndDirtyState(): void
    {
        $nav = new ManageNavigation($this->settings());
        $this->assertTrue($nav->get()['dirty'], 'Never published');
        $this->assertSame('home', $nav->get()['draft']['main'][0]['id'], 'Defaults until a draft is saved');

        $nav->saveDraft($this->doc());
        $resolved = $nav->publish('http://academia.test', 'http://academia.test/academy');

        $this->assertFalse($nav->get()['dirty']);
        $this->assertSame('http://academia.test/', $resolved['main'][0]['href'], 'Absolute for Moodle');
        $this->assertSame('/', $nav->published()['doc']['main'][0]['href'], 'Site-relative on the website');
        $this->assertSame('http://academia.test/academy/course/index.php?categoryid=3', $resolved['main'][1]['children'][0]['href']);

        $nav->saveDraft(['v' => 1, 'main' => [], 'footer' => []]);
        $this->assertTrue($nav->get()['dirty']);
        $this->assertCount(5, $nav->published()['doc']['main'], 'The website keeps the published version');
        $this->assertSame(['home', 'courses', 'store', 'my'], array_column($nav->reset()['main'], 'id'));
    }

    public function testTheWebsiteShowsOnlyWhatThisVisitorMaySee(): void
    {
        $nav = new ManageNavigation($this->settings());
        $nav->saveDraft($this->doc());
        $nav->publish('http://academia.test', 'http://academia.test/academy');
        $doc = $nav->published()['doc'];

        $guest = (new NavigationWebRenderer('es', false))->main($doc);
        $this->assertStringContainsString('<i class="bi bi-house me-1" aria-hidden="true"></i>Inicio', $guest);
        $this->assertStringContainsString('Programación &lt;b&gt;', $guest);
        $this->assertStringContainsString('class="nav-link dropdown-toggle"', $guest);
        $this->assertStringContainsString('Blog', $guest);
        $this->assertStringNotContainsString('Mis cursos', $guest, 'Signed-in only');
        $this->assertStringNotContainsString('Únete', $guest, 'Moodle only');
        $this->assertStringContainsString('Mis cursos', (new NavigationWebRenderer('es', true))->main($doc));
        $this->assertStringContainsString('>Home</a>', (new NavigationWebRenderer('en', false))->main($doc));

        $footer = (new NavigationWebRenderer('es', false))->footer($doc);
        $this->assertStringContainsString('href="mailto:hola@academia.test"', $footer);
        $this->assertStringContainsString('NIT 1<br />' . "\n" . '&lt;script&gt;', $footer);
        $this->assertStringContainsString('© ' . date('Y') . ' Academia', $footer);
        $this->assertStringContainsString('aria-label="Instagram"', $footer);
    }

    public function testMoodleGetsAbsoluteLinksWithoutWebOnlyOnes(): void
    {
        $nav = new ManageNavigation($this->settings());
        $nav->saveDraft($this->doc());
        $export = ExportNavigation::forMoodle($nav->publish('http://academia.test', 'http://academia.test/academy'));

        $labels = array_map(fn (array $i) => $i['label']['es'], $export['nav']['items']);
        $this->assertSame(['Inicio', 'Cursos', 'Mis cursos', 'Únete'], $labels);
        $this->assertSame('fa-house', $export['nav']['items'][0]['icon']);
        $this->assertSame('', $export['nav']['items'][1]['url'], 'A dropdown has no link of its own');
        $this->assertSame('http://academia.test/priv', $export['footer']['columns'][0]['items'][0]['url']);
        $this->assertSame(1, $export['footer']['v']);
    }

    public function testAnEmptyFooterDrawsNothing(): void
    {
        $doc = NavigationDocument::normalize(['v' => NavigationDocument::VERSION, 'main' => [], 'footer' => []]);
        $this->assertSame('', (new NavigationWebRenderer('es', false))->footer($doc), 'No gap in the layout footer when the owner empties it');
    }

    public function testANewAcademyDrawsTheFooterTemplateWithoutHiddenColumns(): void
    {
        $doc = (new ManageNavigation($this->settings()))->get()['draft'];
        $guest = (new NavigationWebRenderer('es', false))->footer($doc);
        $this->assertStringContainsString('Academia', $guest);
        $this->assertStringNotContainsString('Mi cuenta', $guest, 'A column with only signed-in links is hidden from guests');
        $this->assertStringContainsString('Mi cuenta', (new NavigationWebRenderer('es', true))->footer($doc));
    }
}
