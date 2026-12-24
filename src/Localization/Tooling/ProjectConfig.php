<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Tooling;

/** i18n.json of a project: where its texts and its code live, and which languages must be complete. */
final class ProjectConfig
{
    /**
     * @param list<string> $lang lang folders, after the CMS one
     * @param list<string> $locales languages that must be complete; the first one is the reference
     * @param list<string> $code folders scanned for keys and fixed texts
     * @param string|null $manifest file with the modules of every page, written from $pages
     * @param list<string>|null $closed paths already translated, where no fixed text is allowed; null = only Svelte markup is counted
     * @param list<string> $ignore paths without texts for people (console commands, development routes)
     * @param list<string> $allow texts that are the same in every language: brands and acronyms
     * @param list<string> $dynamic key prefixes built at run time ("cms/navigation.scope_")
     */
    private function __construct(
        public readonly array $lang,
        public readonly array $locales,
        public readonly array $code,
        public readonly array $dynamic,
        public readonly ?string $types,
        public readonly ?string $baseline,
        public readonly ?string $manifest,
        public readonly ?PageModuleMap $pages,
        public readonly ?array $closed = null,
        public readonly array $ignore = [],
        public readonly array $allow = [],
        public readonly string $root = '',
    ) {
    }

    public static function read(string $file): self
    {
        $root = dirname((string) realpath($file));
        $data = json_decode((string) file_get_contents($file), true, 16, JSON_THROW_ON_ERROR);
        $path = static fn (string $p): string => "{$root}/{$p}";

        return new self(array_map($path, $data['lang'] ?? []), $data['locales'] ?? ['es', 'en'],
            array_map($path, $data['code'] ?? []), $data['dynamic'] ?? [],
            isset($data['types']) ? $path($data['types']) : null, isset($data['baseline']) ? $path($data['baseline']) : null,
            isset($data['pages']) ? $path($data['pages']['file']) : null,
            isset($data['pages']) ? new PageModuleMap($path($data['pages']['root']), $path($data['pages']['pages']), array_map($path, $data['pages']['shell'])) : null,
            isset($data['fixed']) ? array_map($path, $data['fixed']['closed'] ?? []) : null, array_map($path, $data['fixed']['ignore'] ?? []),
            $data['fixed']['allow'] ?? [], $root);
    }
}
