<?php
declare(strict_types=1);

namespace CeibaCms\Migrations;

use CeibaCms\Migration\CmsBaseMigration;

/** FEAT-026: `translations` only holds the texts changed from a panel, with who changed each one. */
class Migration_20261222000000_AddAuthorToTranslations extends CmsBaseMigration
{
    public const VERSION     = '20261222000000';
    public const DESCRIPTION = 'Record who changed a translation';

    public function up(): void
    {
        $this->schema->addColumn('translations', 'updated_by', 'VARCHAR(64)', ['nullable' => true, 'after' => 'value']);
    }

    public function down(): void
    {
        $this->schema->dropColumn('translations', 'updated_by');
    }
}
