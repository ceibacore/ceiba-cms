<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Tooling;

/** Which modules each page needs, following its imports. "shell" is what every page needs (layouts, header). */
final class PageModuleMap
{
    private const IMPORT = '/(?:from\s+|import\s+|import\(\s*)([\'"])([^\'"]+)\1/';
    private const KEY = '/(?<![\w$.])(?:__|tc|asKey)\(\s*[\'"`]([a-z][a-z0-9_]*(?:\/[a-z][a-z0-9_]*)?)\./';

    /** @var array<string, array{modules: list<string>, imports: list<string>}> */
    private array $files = [];

    /** @param string $root folder of "@/" @param string $pages folder of the pages @param list<string> $entries files of every page */
    public function __construct(private readonly string $root, private readonly string $pages, private readonly array $entries)
    {
    }

    /** @return array{shell: list<string>, pages: array<string, list<string>>} */
    public function build(): array
    {
        $shell = ['common'];
        foreach ($this->entries as $entry) {
            $shell = [...$shell, ...$this->modules($entry)];
        }
        $shell = array_values(array_unique($shell));
        sort($shell);
        $pages = [];
        $found = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->pages, \FilesystemIterator::SKIP_DOTS));
        foreach ($found as $file) {
            if ($file->getExtension() !== 'svelte') {
                continue;
            }
            $modules = array_values(array_diff($this->modules($file->getPathname()), $shell));
            if ($modules !== []) {
                sort($modules);
                $pages[substr($file->getPathname(), strlen($this->pages) + 1, -strlen('.svelte'))] = $modules;
            }
        }
        ksort($pages);

        return ['shell' => $shell, 'pages' => $pages];
    }

    /** @return list<string> */
    private function modules(string $start): array
    {
        $modules = [];
        $seen = [];
        $queue = [$start];
        while (($file = array_pop($queue)) !== null) {
            if (isset($seen[$file])) {
                continue;
            }
            $seen[$file] = true;
            $info = $this->files[$file] ??= $this->read($file);
            $modules = [...$modules, ...$info['modules']];
            $queue = [...$queue, ...$info['imports']];
        }

        return array_values(array_unique($modules));
    }

    /** @return array{modules: list<string>, imports: list<string>} */
    private function read(string $file): array
    {
        $code = (string) preg_replace('/\/\*.*?\*\//s', '', (string) file_get_contents($file)); // examples in comments do not count
        preg_match_all(self::KEY, $code, $keys);
        preg_match_all(self::IMPORT, $code, $imports);
        $paths = array_map(fn (string $import): ?string => $this->resolve($import, dirname($file)), $imports[2]);

        return ['modules' => array_values(array_unique($keys[1])), 'imports' => array_values(array_filter($paths))];
    }

    /** Project files only; packages and styles have no texts. */
    private function resolve(string $import, string $folder): ?string
    {
        $base = match (true) {
            str_starts_with($import, '@/') => $this->root . substr($import, 1),
            str_starts_with($import, '.') => "{$folder}/{$import}",
            default => null,
        };
        foreach ($base === null ? [] : ['', '.ts', '.svelte', '/index.ts', '.js'] as $suffix) {
            $path = realpath($base . $suffix);
            if ($path !== false && is_file($path) && preg_match('/\.(svelte|ts|js)$/', $path) === 1) {
                return $path;
            }
        }

        return null;
    }
}
