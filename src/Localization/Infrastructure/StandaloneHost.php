<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Infrastructure;

use CeibaCms\Localization\Domain\CatalogueCache;
use CeibaCms\Localization\Domain\LocalizationHost;
use CeibaCms\Localization\Domain\OverrideLayer;

/** The CMS on its own, without a host application: its files plus the changes of its database, uncached. */
final class StandaloneHost implements LocalizationHost
{
    public function __construct(private readonly \CeibaDB $db)
    {
    }

    public function langPaths(): array
    {
        return [];
    }

    public function publicModules(): array
    {
        return ['common'];
    }

    public function layers(): array
    {
        return [new OverrideLayer('platform', fn () => new CeibaDbOverrideStore($this->db))];
    }

    public function cache(): CatalogueCache
    {
        return new class implements CatalogueCache {
            /** @var array<string, mixed> */
            private array $values = [];

            public function get(string $key): mixed
            {
                return $this->values[$key] ?? null;
            }

            public function put(string $key, mixed $value): void
            {
                $this->values[$key] = $value;
            }
        };
    }
}
