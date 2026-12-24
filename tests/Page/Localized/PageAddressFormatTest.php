<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Page\Localized;

use CeibaCms\DataSource\Application\ContentRoutes;
use CeibaCms\DataSource\Domain\InvalidDataQuery;
use CeibaCms\Migration\CmsSchemaBuilder;
use CeibaCms\Migrations\Migration_20261223000000_LocalizePages;
use CeibaCms\Support\Exceptions\InvalidMenuException;
use CeibaCms\Support\Validators\PageValidator;

require_once dirname(__DIR__, 3) . '/migrations/20261223000000_localize_pages.php';

final class PageAddressFormatTest extends LocalizedPagesTestCase
{
    /** F-4: the panels already accepted them. */
    public function testTheApiAcceptsAddressesWithSegments(): void
    {
        PageValidator::validatePage(['title' => 'A', 'slug' => 'blog/internet-sale', 'content' => []]);
        PageValidator::validateMetadata(['slug' => 'a/b/c']);
        foreach (['/a', 'a/', 'a//b', '../a', "a\n", 'a b'] as $slug) {
            try {
                PageValidator::validateMetadata(['slug' => $slug]);
                self::fail($slug);
            } catch (InvalidMenuException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testAModulePrefixCannotBeALanguage(): void
    {
        $routes = new ContentRoutes($this->settings(), null, $this->rules()->isLanguagePath(...));
        $routes->save(['module:x' => ['prefix' => 'cursos']]);
        $this->expectException(InvalidDataQuery::class);
        $routes->save(['module:x' => ['prefix' => 'fr']]);
    }

    public function testTheMigrationKeepsAUniqueAddressAtEveryStepAndUsesThePrefix(): void
    {
        $up = new CmsSchemaBuilder('tenant_');
        (new Migration_20261223000000_LocalizePages($up))->up();
        $sql = implode("\n", $up->getSqlLog());
        self::assertStringContainsString("UPDATE `tenant_pages` SET `translation_group` = `id`", $sql);
        self::assertStringContainsString('FROM `tenant_languages` l JOIN `tenant_settings` s', $sql);
        self::assertStringContainsString("WHERE `kind` = 'page'", $sql);
        self::assertGreaterThan(strpos($sql, 'uq_pages_slug_locale'), strrpos($sql, 'uq_pages_slug`'));

        $down = new CmsSchemaBuilder('tenant_');
        (new Migration_20261223000000_LocalizePages($down))->down();
        self::assertStringContainsString('uq_pages_slug', $down->getSqlLog()[0], 'Repeated addresses stop it before anything is dropped');
        self::assertStringNotContainsString('DELETE', implode("\n", $down->getSqlLog()));
    }
}
