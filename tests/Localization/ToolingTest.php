<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Localization;

use CeibaCms\Localization\Tooling\FixedText\Finder;
use CeibaCms\Localization\Tooling\PageModuleMap;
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
        $this->put('code/B.ts', "__('shop.nope'); __('shop.kind_x'); tc(\"shop.title\", 2); __('shop.ti' ); __('shop.t_' . x); __('shop.');");
        self::assertSame(['shop.nope', 'shop.t_', 'shop.ti'], array_map(static fn (string $p): string => explode(':', $p)[0], $this->check()->run()));
    }

    public function testANewFixedTextFailsAndTheLimitNeverGoesUp(): void
    {
        $this->put('code/C.svelte', '<input placeholder="Buscar">');
        self::assertContains('Fixed texts went up from 1 to 2: use a key instead', $this->check()->run());
        self::assertSame(1, $this->check()->write());
    }

    public function testExpressionsAndScriptsAreNotFixedTexts(): void
    {
        self::assertSame([], array_filter(Finder::find('A.svelte', "<script>x = 'Hola'</script><b>{__('a.b')}</b><i>{x ? { a: 'Uno' }.a : ''}</i> <u>·</u>"), static fn (array $t): bool => $t['kind'] === 'svelte'));
    }

    public function testEachPageGetsTheModulesOfItsImports(): void
    {
        mkdir("{$this->root}/code/pages/Shop", 0777, true);
        $this->put('code/Layout.svelte', "<b>{__('menu.home')}</b>");
        $this->put('code/Row.svelte', "<script>import Row from './Row.svelte';</script>{asKey(`rows.kind_\${kind}`)}");
        $this->put('code/pages/Shop/List.svelte', "<script>import Row from '@/Row.svelte'; const x = () => import('../../lazy');</script>{__('shop.title')}");
        $this->put('code/lazy.ts', "export const t = () => tc('cms/media.count', 2);");
        $this->put('code/pages/Empty.svelte', "{__('common.actions.save')}");
        $map = new PageModuleMap("{$this->root}/code", "{$this->root}/code/pages", ["{$this->root}/code/Layout.svelte"]);
        self::assertSame(['shell' => ['common', 'menu'], 'pages' => ['Shop/List' => ['cms/media', 'rows', 'shop']]], $map->build());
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
