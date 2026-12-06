<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Support;

use CeibaCms\Menu\Presentation\CeibaMenuCache;
use CeibaCms\Support\Infrastructure\SharedDirectory;
use PHPUnit\Framework\TestCase;

/**
 * PHP-FPM (www-data) and the console user share cache and media folders through their group:
 * every folder and file the CMS creates there must stay group-writable whatever the umask.
 */
final class SharedDirectoryTest extends TestCase
{
    private string $root;
    private int $umask;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/ceiba_shared_' . uniqid();
        $this->umask = umask(0022);
    }

    protected function tearDown(): void
    {
        umask($this->umask);
        exec('rm -rf ' . escapeshellarg($this->root));
    }

    public function testEveryCreatedLevelIsGroupWritableDespiteUmask(): void
    {
        SharedDirectory::ensure($this->root . '/a/b/c');

        foreach (['', '/a', '/a/b', '/a/b/c'] as $level) {
            $this->assertSame('775', $this->mode($this->root . $level), "level '{$level}'");
        }
    }

    public function testMenuCacheFoldersAndFilesAreShared(): void
    {
        $cache = new CeibaMenuCache($this->root, 3600);
        $cache->set('main', ['label' => 'Home']);
        $cache->setRendered('main', '<ul></ul>');

        $this->assertSame('775', $this->mode($this->root . '/storage/cache/menus'));
        $files = glob($this->root . '/storage/cache/menus/*.json');
        $this->assertCount(2, $files);
        foreach ($files as $file) {
            $this->assertSame('664', $this->mode($file), basename($file)); // tempnam() alone leaves 0600
        }
        $this->assertSame(['label' => 'Home'], $cache->get('main'));
    }

    private function mode(string $path): string
    {
        clearstatcache();

        return substr(sprintf('%o', fileperms($path)), -3);
    }
}
