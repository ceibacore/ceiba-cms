<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Localization;

use CeibaCms\Localization\Application\LocaleDirectory;
use CeibaCms\Localization\Domain\CatalogueCache;
use CeibaCms\Localization\Domain\LocalizationHost;
use CeibaCms\Localization\Domain\OverrideLayer;
use CeibaCms\Localization\Domain\ProtectsModules;
use CeibaCms\Localization\Infrastructure\CeibaDbLanguageRepository;
use CeibaCms\Localization\Infrastructure\CeibaDbOverrideStore;
use CeibaCms\Localization\Localization;
use CeibaDB;
use PHPUnit\Framework\TestCase;

/** SQLite databases, one shared cache and a host with temporary lang files. */
abstract class LocalizationTestCase extends TestCase
{
    protected string $lang;
    protected CatalogueCache $cache;

    protected function setUp(): void
    {
        $this->lang = sys_get_temp_dir() . '/i18n_' . bin2hex(random_bytes(5));
        $this->cache = new class implements CatalogueCache {
            /** @var array<string, mixed> */
            public array $values = [];
            public bool $broken = false;

            public function get(string $key): mixed
            {
                return $this->broken ? throw new \RuntimeException('cache down') : ($this->values[$key] ?? null);
            }

            public function put(string $key, mixed $value): void
            {
                $this->broken ? throw new \RuntimeException('cache down') : $this->values[$key] = $value;
            }
        };
        $this->file('es', 'store', ['title' => 'Tienda', 'hello' => 'Hola :name', 'only_es' => 'Solo en español', 'failed' => 'Error: ']);
        $this->file('en', 'store', ['title' => 'Store', 'hello' => 'Hello :name']);
        $this->file('es', 'panel', ['title' => 'Panel']);
        $this->file('en', 'panel', ['title' => 'Dashboard']);
    }

    protected function tearDown(): void
    {
        foreach ([...(glob("{$this->lang}/*/*.php") ?: []), ...(glob("{$this->lang}/*/*/*.php") ?: [])] as $file) {
            unlink($file);
        }
        array_map('rmdir', [...(glob("{$this->lang}/*/*", GLOB_ONLYDIR) ?: []), ...(glob("{$this->lang}/*") ?: []), $this->lang]);
    }

    /** @param array<string, mixed> $lines */
    protected function file(string $locale, string $module, array $lines): void
    {
        @mkdir(dirname("{$this->lang}/{$locale}/{$module}"), 0777, true);
        file_put_contents("{$this->lang}/{$locale}/{$module}.php", '<?php return ' . var_export($lines, true) . ';');
    }

    protected function database(): CeibaDB
    {
        $prefix = 'i' . bin2hex(random_bytes(4)) . '_';
        $db = CeibaDB::getInstance(['driver' => 'sqlite', 'db' => ':memory:', 'prefix' => $prefix]);
        $db->pdo()->exec("CREATE TABLE {$prefix}languages (id TEXT PRIMARY KEY, code TEXT, label TEXT, flag TEXT, is_active INT, is_default INT, created_at TEXT, updated_at TEXT)");
        $db->pdo()->exec("CREATE TABLE {$prefix}translations (id TEXT PRIMARY KEY, language_id TEXT, `group` TEXT, `key` TEXT, value TEXT, updated_by TEXT, created_at TEXT, updated_at TEXT)");
        foreach ([['es', 'Español', 1, 1], ['en', 'English', 1, 0], ['fr', 'Français', 0, 0]] as [$code, $label, $active, $default]) {
            $db->query('languages')->insert(['id' => "id-{$code}", 'code' => $code, 'label' => $label, 'is_active' => $active, 'is_default' => $default]);
        }

        return $db;
    }

    /** One request: the platform layer and, for an academy, its own one. */
    protected function request(?CeibaDB $platform, ?CeibaDB $academy = null, string $id = 'a'): Localization
    {
        $layers = [new OverrideLayer('platform', static fn () => $platform === null
            ? throw new \RuntimeException('database down') : new CeibaDbOverrideStore($platform))];
        if ($academy !== null) {
            $layers[] = new OverrideLayer("tenant:{$id}", static fn () => new CeibaDbOverrideStore($academy), true);
        }
        $host = new class($this->lang, $layers, $this->cache) implements LocalizationHost, ProtectsModules {
            /** @param list<OverrideLayer> $layers */
            public function __construct(private string $lang, private array $layers, private CatalogueCache $cache)
            {
            }

            public function langPaths(): array
            {
                return [$this->lang];
            }

            public function publicModules(): array
            {
                return ['common', 'store', 'shop/*'];
            }

            public function protectedModules(): array
            {
                return ['shop/checkout'];
            }

            public function layers(): array
            {
                return $this->layers;
            }

            public function cache(): CatalogueCache
            {
                return $this->cache;
            }
        };
        $languages = $academy ?? $platform;

        return new Localization($host, new LocaleDirectory($languages === null ? null : new CeibaDbLanguageRepository($languages)));
    }
}
