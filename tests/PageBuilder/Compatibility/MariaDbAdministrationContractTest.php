<?php
declare(strict_types=1);

namespace CeibaCms\Tests\PageBuilder\Compatibility;

use CeibaCms\Page\Infrastructure\CeibaDbPageRepository;
use PHPUnit\Framework\TestCase;

/** The migrated schema, panel searches and edited texts against a real MariaDB/MySQL server. Opt-in: CMS_CONTRACT_DB_*. */
final class MariaDbAdministrationContractTest extends TestCase
{
    use MariaDbContractSchema;

    public function testMigrationsCreateTheOperationalSchema(): void
    {
        $columns = static fn (string $table) => self::$db->pdo()->query(
            "SELECT COLUMN_NAME, EXTRA, IS_NULLABLE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . self::$prefix . $table . "'"
        )->fetchAll(\PDO::FETCH_UNIQUE);
        $outbox = $columns('page_publication_outbox');
        self::assertStringContainsString('auto_increment', $outbox['sequence']['EXTRA']);
        self::assertSame('NO', $outbox['attempts']['IS_NULLABLE']);
        self::assertArrayHasKey('public_content_hash', $columns('page_revision_heads'));
        self::assertSame('NO', $columns('page_revisions')['pinned']['IS_NULLABLE']);
        self::assertStringContainsString('auto_increment', $columns('page_revision_audit')['id']['EXTRA']);
        self::assertArrayHasKey('token_hash', $columns('page_preview_tokens'));
    }

    public function testAdministrativeSearchEscapesWildcardsOnMariaDb(): void
    {
        $insert = self::$db->pdo()->prepare("INSERT INTO " . self::$prefix . "pages (id, title, slug, translation_group, status, sort_order, created_at, updated_at)
            VALUES (?, ?, ?, ?, 'draft', 0, NOW(), NOW())");
        $insert->execute(['like-1', 'Zeta 100% real', 'like-1', 'like-1']);
        $insert->execute(['like-2', 'Zeta 1000 real', 'like-2', 'like-2']);
        $insert->execute(['like-3', 'Zeta a_b', 'like-3', 'like-3']);
        $insert->execute(['like-4', 'Zeta axb', 'like-4', 'like-4']);
        $insert->execute(['like-5', "Zeta it's back\\slash!", 'like-5', 'like-5']);
        $list = new \CeibaCms\Page\Application\ListAdministrativePages(new CeibaDbPageRepository(self::$db));
        $ids = static fn (array $rows) => array_column($rows, 'id');
        self::assertSame(['like-1'], $ids($list->execute(null, '100%')));
        self::assertSame(['like-3'], $ids($list->execute(null, 'a_b')));
        self::assertSame(['like-5'], $ids($list->execute(null, 'back\\slash!')));
        self::assertSame(['like-5'], $ids($list->execute(null, "it's")));
    }

    /** `group` and `key` are reserved words: the store must quote them on MariaDB. */
    public function testChangedTextsAreStoredOncePerKeyOnMariaDb(): void
    {
        $p = self::$prefix;
        self::$db->pdo()->exec("INSERT INTO {$p}languages (id, code, label, is_active, is_default, created_at, updated_at) VALUES ('lang-ct', 'ct', 'Contract', 1, 0, NOW(), NOW())");
        $store = new \CeibaCms\Localization\Infrastructure\CeibaDbOverrideStore(self::$db);
        $store->put('ct', 'cms/media', 'library.title', 'Uno', '7');
        $store->put('ct', 'cms/media', 'library.title', 'Dos', '8');
        $store->put('ct', 'common', 'actions.save', 'Guardar ya', null);
        self::assertSame(['library.title' => 'Dos'], $store->messages('ct', 'cms/media'));
        $store->reset('ct', 'cms/media', 'library.title');
        self::assertSame([], $store->messages('ct', 'cms/media'));
        self::assertSame(['actions.save' => 'Guardar ya'], $store->messages('ct', 'common'));
    }
}
