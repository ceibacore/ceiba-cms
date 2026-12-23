<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Localization;

use CeibaCms\Localization\Tooling\CodeScanner;
use CeibaCms\Localization\Tooling\ProjectCheck;
use CeibaCms\Localization\Tooling\ProjectConfig;
use PHPUnit\Framework\TestCase;

final class ToolingTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/i18n_tool_' . bin2hex(random_bytes(5));
        foreach (['lang/es', 'lang/en', 'code'] as $folder) {
            mkdir("{$this->root}/{$folder}", 0777, true);
        }
        $this->put('i18n.json', '{"lang":["lang"],"locales":["es","en"],"code":["code"],"types":"keys.d.ts","baseline":"base.json","dynamic":["shop.kind_"]}');
        $this->put('lang/es/shop.php', "<?php return ['title' => 'Tienda', 'hi' => 'Hola :name'];");
        $this->put('lang/en/shop.php', "<?php return ['title' => 'Shop', 'hi' => 'Hi :name'];");
        $this->put('code/A.svelte', "<script>const n = 'Texto';</script><h1>{__('shop.title')}</h1><p>Texto fijo</p>");
        $this->check()->write();
    }

    protected function tearDown(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->root);
    }

    public function testTheCatalogueOfTheCmsIsComplete(): void
    {
        self::assertSame([], (new ProjectCheck(ProjectConfig::read(dirname(__DIR__, 2) . '/i18n.json')))->run());
    }

    public function testACorrectProjectPasses(): void
    {
        self::assertSame([], $this->check()->run());
        self::assertStringContainsString("| 'shop.title'", (string) file_get_contents("{$this->root}/keys.d.ts"));
    }

    public function testAMissingTextFails(): void
    {
        $this->put('lang/en/shop.php', "<?php return ['title' => 'Shop'];");
        self::assertContains('shop.hi: missing in en', $this->check()->run());
    }

    public function testADifferentParameterFails(): void
    {
        $this->put('lang/en/shop.php', "<?php return ['title' => 'Shop', 'hi' => 'Hi :nombre'];");
        self::assertContains('shop.hi: different :parameters in en', $this->check()->run());
    }

    public function testAnUnknownKeyFailsAndADynamicOneDoesNot(): void
    {
        $this->put('code/B.ts', "__('shop.nope'); __('shop.kind_x'); tc(\"shop.title\", 2);");
        self::assertSame(['shop.nope: used in B.ts but has no text'], $this->check()->run());
    }

    public function testANewFixedTextFailsAndTheLimitNeverGoesUp(): void
    {
        $this->put('code/C.svelte', '<input placeholder="Buscar">');
        self::assertContains('Fixed texts went up from 1 to 2: use a key instead', $this->check()->run());
        self::assertSame(1, $this->check()->write());
    }

    public function testExpressionsAndScriptsAreNotFixedTexts(): void
    {
        self::assertSame(0, CodeScanner::countFixed("<script>x = 'Hola'</script><b>{__('a.b')}</b><i>{x ? { a: 'Uno' }.a : ''}</i> <u>·</u>"));
    }

    private function check(): ProjectCheck
    {
        return new ProjectCheck(ProjectConfig::read("{$this->root}/i18n.json"));
    }

    private function put(string $file, string $content): void
    {
        file_put_contents("{$this->root}/{$file}", $content);
    }
}
