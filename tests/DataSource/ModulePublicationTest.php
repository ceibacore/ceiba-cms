<?php
declare(strict_types=1);

namespace CeibaCms\Tests\DataSource;

use CeibaCms\DataSource\Application\DataSourceRegistry;
use CeibaCms\DataSource\Domain\DataQuery;
use CeibaCms\DataSource\Domain\QueryContext;
use CeibaCms\DataSource\Infrastructure\ModuleQueryRunner;
use CeibaCms\DataSource\Infrastructure\ModuleRelationLabels;
use CeibaCms\DataSource\Infrastructure\ModuleSourceAdapter;
use CeibaCms\DynamicModule\Domain\Entity\ModuleDefinition;
use CeibaCms\DynamicModule\Domain\Entity\ModuleField;
use CeibaDB;
use PHPUnit\Framework\TestCase;

/**
 * Publication field of a dynamic module: drafts (false boolean, empty date) and scheduled records (future date)
 * never reach listings, search or record URLs; modules without one keep every record public.
 */
final class ModulePublicationTest extends TestCase
{
    private CeibaDB $db;
    private string $prefix;
    private QueryContext $context;

    protected function setUp(): void
    {
        $prefix = $this->prefix = 'pub_' . bin2hex(random_bytes(4)) . '_';
        $this->db = getenv('DB_HOST') ? CeibaDB::getInstance(['driver' => 'mysql', 'host' => getenv('DB_HOST'), 'port' => (int) (getenv('DB_PORT') ?: 3306),
            'db' => getenv('DB_NAME'), 'username' => getenv('DB_USER'), 'password' => (string) getenv('DB_PASS'), 'prefix' => $prefix])
            : CeibaDB::getInstance(['driver' => 'sqlite', 'db' => ':memory:', 'prefix' => $prefix]);
        $this->db->pdo()->exec("CREATE TABLE {$prefix}cms_posts (id VARCHAR(36) PRIMARY KEY, title VARCHAR(100), slug VARCHAR(100),
            published_at VARCHAR(30), featured TINYINT(1), created_at VARCHAR(30), updated_at VARCHAR(30), deleted_at VARCHAR(30))");
        foreach ([['a', 'Live', 'live', "'2026-01-10 08:00:00'", 1], ['b', 'Draft', 'draft', 'NULL', 0],
            ['c', 'Scheduled', 'later', "'2026-12-31 09:00:00'", 1], ['d', 'Live too', 'live-too', "'2026-06-01 00:00:00'", 0]] as $i => [$id, $title, $slug, $at, $flag]) {
            $this->db->pdo()->exec("INSERT INTO {$prefix}cms_posts VALUES ('{$id}', '{$title}', '{$slug}', {$at}, {$flag}, '2026-01-0" . ($i + 1) . "', NULL, NULL)");
        }
        $this->context = new QueryContext('site-a');
    }

    protected function tearDown(): void
    {
        $this->db->pdo()->exec("DROP TABLE IF EXISTS {$this->prefix}cms_posts");
    }

    public function test_dated_publication_hides_drafts_and_scheduled_records(): void
    {
        $registry = $this->registry(['name' => 'published_at', 'type' => 'datetime', 'label' => 'Publicado', 'isPublication' => true]);

        self::assertSame(['Live', 'Live too'], $this->titles($registry));
        self::assertSame(['Live too'], $this->titles($registry, ['search' => 'too']));
        self::assertNotNull($registry->single('module:posts', 'live', $this->context));
        self::assertNull($registry->single('module:posts', 'draft', $this->context), 'a draft has no URL');
        self::assertNull($registry->single('module:posts', 'later', $this->context), 'a scheduled post has no URL yet');
    }

    public function test_a_boolean_publication_field_shows_only_true_records(): void
    {
        $registry = $this->registry(['name' => 'featured', 'type' => 'boolean', 'label' => 'Publicado', 'isPublication' => true]);

        self::assertSame(['Live', 'Scheduled'], $this->titles($registry));
    }

    public function test_without_a_publication_field_every_record_is_public(): void
    {
        $registry = $this->registry(['name' => 'published_at', 'type' => 'datetime', 'label' => 'Publicado']);

        self::assertCount(4, $this->titles($registry));
    }

    public function test_publication_fields_are_validated_and_serialised(): void
    {
        $field = ModuleField::fromArray(['name' => 'published_at', 'type' => 'date', 'label' => 'P', 'isPublication' => true]);
        self::assertTrue($field->toArray()['isPublication']);
        self::assertFalse(ModuleField::fromArray(['name' => 'x', 'type' => 'text', 'label' => 'X'])->isPublication);

        $this->expectException(\InvalidArgumentException::class);
        ModuleField::fromArray(['name' => 'title', 'type' => 'text', 'label' => 'T', 'isPublication' => true]);
    }

    public function test_a_module_has_at_most_one_publication_field(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ModuleDefinition::fromArray(['id' => '1', 'module_id' => 'm', 'name' => 'P', 'slug' => 'p', 'fields' => [
            ['name' => 'a', 'type' => 'boolean', 'label' => 'A', 'isPublication' => true],
            ['name' => 'b', 'type' => 'date', 'label' => 'B', 'isPublication' => true],
        ]]);
    }

    /** @param array<string, mixed> $publication */
    private function registry(array $publication): DataSourceRegistry
    {
        $module = ModuleDefinition::fromArray(['id' => '1', 'module_id' => 'm1', 'name' => 'Posts', 'slug' => 'posts', 'fields' => [
            ['name' => 'title', 'type' => 'text', 'label' => 'Título'],
            ['name' => 'slug', 'type' => 'text', 'label' => 'Slug', 'isSearchable' => false],
            $publication,
        ]]);
        $registry = new DataSourceRegistry();
        $now = fn () => new \DateTimeImmutable('2026-11-29 12:00:00');
        $registry->register(new ModuleSourceAdapter($module, new ModuleQueryRunner($this->db, $now),
            new ModuleRelationLabels($this->db, new InMemoryDefinitions([$module]))));

        return $registry;
    }

    /** @return list<string> */
    private function titles(DataSourceRegistry $registry, array $query = []): array
    {
        $result = $registry->query(DataQuery::fromArray(['source' => 'module:posts', 'sort' => [['field' => 'title', 'direction' => 'asc']]] + $query),
            $this->context)->toArray();

        return array_column($result['items'], 'title');
    }
}
