<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Support;

use CeibaCms\CeibaCms;
use PHPUnit\Framework\TestCase;

/**
 * The process-wide container can be dropped (reset) and is dropped by boot() when the configuration changes.
 */
final class CeibaCmsResetTest extends TestCase
{
    private const KEY = 'CEIBA_CMS_RESET_TEST';

    protected function tearDown(): void
    {
        CeibaCms::reset();
        putenv(self::KEY);
        unset($_ENV[self::KEY]);
        parent::tearDown();
    }

    public function testResetDropsTheCachedContainer(): void
    {
        $this->seedContainer();

        CeibaCms::reset();

        $this->assertNull($this->cachedContainer());
    }

    public function testBootWithNewConfigurationResetsTheContainer(): void
    {
        CeibaCms::boot([self::KEY => 'first']);
        $this->seedContainer();

        CeibaCms::boot([self::KEY => 'second']);

        $this->assertNull($this->cachedContainer());
        $this->assertSame('second', getenv(self::KEY));
        $this->assertSame('second', $_ENV[self::KEY]);
    }

    public function testBootWithSameConfigurationKeepsTheContainer(): void
    {
        CeibaCms::boot([self::KEY => 'same']);
        $this->seedContainer();

        CeibaCms::boot([self::KEY => 'same']);

        $this->assertSame(['seeded' => true], $this->cachedContainer());
    }

    public function testBootComparesValuesAsStrings(): void
    {
        CeibaCms::boot([self::KEY => 3306]);
        $this->seedContainer();

        CeibaCms::boot([self::KEY => '3306']);

        $this->assertSame(['seeded' => true], $this->cachedContainer());
    }

    public function testContainerIsServedFromCacheUntilReset(): void
    {
        $this->seedContainer();

        $this->assertSame(['seeded' => true], CeibaCms::container());
    }

    private function seedContainer(): void
    {
        (new \ReflectionProperty(CeibaCms::class, 'container'))->setValue(null, ['seeded' => true]);
    }

    private function cachedContainer(): ?array
    {
        return (new \ReflectionProperty(CeibaCms::class, 'container'))->getValue();
    }
}
