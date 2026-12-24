<?php
declare(strict_types=1);

namespace CeibaCms\Tests\PageBuilder\Compatibility;

use CeibaCms\Migration\CmsMigrationGenerator;
use CeibaCms\Migration\CmsMigrationRunner;
use CeibaDB;

/** Schema of the MariaDB contract tests: the real migrations under a prefix of its own, dropped at the end. */
trait MariaDbContractSchema
{
    private static ?CeibaDB $db = null;
    private static string $prefix = '';

    public static function setUpBeforeClass(): void
    {
        if (!getenv('CMS_CONTRACT_DB_HOST')) {
            return;
        }
        self::$prefix = 'ct_' . bin2hex(random_bytes(3)) . '_';
        self::$db = CeibaDB::getInstance(self::config(self::$prefix));
        (new CmsMigrationRunner(new CmsMigrationGenerator(dirname(__DIR__, 3) . '/migrations', self::$prefix), self::$db, self::$prefix))->up();
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$db === null) {
            return;
        }
        $pdo = self::$db->pdo();
        $tables = $pdo->query("SHOW TABLES LIKE '" . self::$prefix . "%'")->fetchAll(\PDO::FETCH_COLUMN);
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($tables as $table) {
            $pdo->exec("DROP TABLE `{$table}`");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    }

    protected function setUp(): void
    {
        if (self::$db === null) {
            self::markTestSkipped('Set CMS_CONTRACT_DB_* to run the MariaDB contract test');
        }
    }

    private static function config(string $prefix): array
    {
        return ['driver' => 'mysql', 'host' => getenv('CMS_CONTRACT_DB_HOST'), 'port' => (int) (getenv('CMS_CONTRACT_DB_PORT') ?: 3306),
            'db' => getenv('CMS_CONTRACT_DB_NAME'), 'username' => getenv('CMS_CONTRACT_DB_USER'),
            'password' => getenv('CMS_CONTRACT_DB_PASS'), 'prefix' => $prefix];
    }
}
