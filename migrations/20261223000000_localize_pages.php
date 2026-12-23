<?php
declare(strict_types=1);

namespace CeibaCms\Migrations;

use CeibaCms\Migration\CmsBaseMigration;

/**
 * FEAT-027: a page is a version in one language; its versions share `translation_group`. Current pages take the site's
 * default language. Site parts keep an empty language: their rules already say where they apply.
 */
class Migration_20261223000000_LocalizePages extends CmsBaseMigration
{
    public const VERSION     = '20261223000000';
    public const DESCRIPTION = 'Give every page a language and a translation group';

    public function up(): void
    {
        $pages = $this->schema->table('pages');
        $languages = $this->schema->table('languages');
        $settings = $this->schema->table('settings');

        $this->schema->addColumn('pages', 'locale', 'VARCHAR(10)', ['nullable' => false, 'default' => '', 'after' => 'slug']);
        $this->schema->addColumn('pages', 'translation_group', 'VARCHAR(36)', ['nullable' => false, 'default' => '', 'after' => 'locale']);
        $this->schema->addColumn('pages', 'missing_locale_mode', 'VARCHAR(20)', ['nullable' => true, 'after' => 'translation_group']);
        $this->schema->statement("UPDATE `{$pages}` SET `translation_group` = `id`");
        // The same order as LocaleDirectory::default(): the site language if active, the default language, Spanish.
        $this->schema->statement("UPDATE `{$pages}` SET `locale` = COALESCE("
            . "(SELECT l.`code` FROM `{$languages}` l JOIN `{$settings}` s ON s.`value` = l.`code` WHERE s.`key` = 'site_language' AND l.`is_active` = 1 LIMIT 1), "
            . "(SELECT d.`code` FROM `{$languages}` d WHERE d.`is_default` = 1 AND d.`is_active` = 1 LIMIT 1), 'es') WHERE `kind` = 'page'");
        $this->schema->addIndex('pages', ['slug', 'locale'], 'uq_pages_slug_locale', true);
        $this->schema->addIndex('pages', ['translation_group', 'locale'], 'uq_pages_group_locale', true);
        $this->schema->dropIndex('pages', 'uq_pages_slug');
    }

    /** The first statement fails, and nothing is lost, while two versions share an address: the error names it. */
    public function down(): void
    {
        $this->schema->addIndex('pages', 'slug', 'uq_pages_slug', true);
        $this->schema->dropIndex('pages', 'uq_pages_group_locale');
        $this->schema->dropIndex('pages', 'uq_pages_slug_locale');
        $this->schema->dropColumn('pages', 'missing_locale_mode');
        $this->schema->dropColumn('pages', 'translation_group');
        $this->schema->dropColumn('pages', 'locale');
    }
}
