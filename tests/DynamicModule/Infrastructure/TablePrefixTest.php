<?php

declare(strict_types=1);

namespace CeibaCms\Tests\DynamicModule\Infrastructure;

use CeibaCms\DynamicModule\Domain\Entity\ModuleDefinition;
use CeibaCms\DynamicModule\Domain\Entity\ModuleField;
use CeibaCms\DynamicModule\Infrastructure\DynamicTableManager;
use CeibaCms\DynamicModule\Infrastructure\GenericModuleRepository;
use CeibaCms\Tests\TestCase;

final class TablePrefixTest extends TestCase
{
    public function test_schema_and_repository_use_the_same_name_when_prefix_is_cms(): void
    {
        if ($this->db->getPrefix() !== 'cms_') {
            $this->markTestSkipped('Run this regression with DB_PREFIX=cms_');
        }
        $slug = 'prefix_regression_'.bin2hex(random_bytes(4));
        $definition = new ModuleDefinition('definition', 'module', 'Test', $slug, [
            new ModuleField(name: 'title', type: 'text', label: 'Title'),
        ]);
        $manager = new DynamicTableManager($this->db);
        $repository = new GenericModuleRepository($this->db);
        try {
            $manager->createTable($definition);
            $id = $repository->create($definition->tableName(), ['title' => 'Saved']);
            $row = $this->db->query($definition->tableName())->where('id', '=', $id)->first();
            self::assertSame('Saved', $row['title']);
            $manager->addColumn($definition->tableName(), new ModuleField(name: 'notes', type: 'text', label: 'Notes'));
            $repository->update($definition->tableName(), $id, ['notes' => 'Updated']);
            $row = $this->db->query($definition->tableName())->where('id', '=', $id)->first();
            self::assertSame('Updated', $row['notes']);
        } finally {
            $manager->dropTable($definition->tableName());
        }
    }
}
